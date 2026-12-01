<?php

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Core\Database;
use PDO;

/**
 * Shipyard queue of a planet (ships and defenses): what can be built and the
 * progress of the queue.
 */
final class Shipyard
{
    protected $_currentPlanet = null;
    protected $_currentUser = null;
    protected $_queue = null;

    private $_now = 0;

    /** @var array<int, int> units completed since the last save, element => count */
    private array $_built = [];

    /** Queue and start time as stored, to detect a concurrent update before saving. */
    private ?string $_storedQueue = null;
    private mixed $_storedStart = null;

    protected $_resourcesTypes = array(
        Element::RESOURCE_METAL,
        Element::RESOURCE_CRYSTAL,
        Element::RESOURCE_DEUTERIUM
        );

    protected static $_instances = array();

    public static function factory($currentPlanet, $currentUser)
    {
        if (!isset($currentPlanet['id'])) {
            return false;
        }

        if (!isset(self::$_instances[$currentPlanet['id']])) {
            self::$_instances[$currentPlanet['id']] = new self($currentPlanet, $currentUser);
        }
        return self::$_instances[$currentPlanet['id']];
    }

    public function __construct($currentPlanet, $currentUser)
    {
        $this->_currentPlanet = $currentPlanet;
        $this->_currentUser = $currentUser;

        $this->_queue = \Xmke\Xnova\Common\SerializedArray::decode($currentPlanet['b_hangar_id'] ?? null);
        $this->_storedQueue = isset($currentPlanet['b_hangar_id']) ? (string) $currentPlanet['b_hangar_id'] : null;
        $this->_storedStart = $currentPlanet['b_hangar'] ?? null;

        $this->_now = time();
    }

    protected function _now()
    {
        return $this->_now;
    }

    public function save()
    {
        global $reslist, $resource;

        $this->_currentPlanet['b_hangar_id'] = serialize($this->_queue);

        $sql = "UPDATE {{table}} AS planet SET ";
        $parameters = [];

        $fieldList = array_merge($reslist[Element::TYPE_SHIP], $reslist[Element::TYPE_DEFENSE]);
        foreach ($fieldList as $field) {
            $column = $resource[$field];
            $sql .= "`{$column}`=?,";
            $parameters[] = $this->_currentPlanet[$column];
        }

        foreach ($this->_resourcesTypes as $field) {
            $sql .= "`{$field}`=?,";
            $parameters[] = $this->_currentPlanet[$field];
        }

$sql .=<<<SQL_EOF
  b_hangar_id = ?,
  b_hangar    = ?,
  last_update    = ?
  WHERE planet.id=? AND b_hangar_id <=> ? AND b_hangar <=> ?
  /*save*/
SQL_EOF;
        $saved = Database::query($sql, 'planets', [...$parameters, $this->_currentPlanet['b_hangar_id'], $this->_now(), $this->_currentPlanet['last_update'], $this->_currentPlanet['id'], $this->_storedQueue, $this->_storedStart])->rowCount() === 1;
        // Units completed by another request at the same time are not counted twice.
        if ($saved && $this->_built !== []) {
            (new \Xmke\Xnova\Game\Score\ScoreChange())->unitSet($this->_built)->apply((int) $this->_currentPlanet['id_owner']);
        }
        $this->_built = [];
        $this->_storedQueue = $this->_currentPlanet['b_hangar_id'];
        $this->_storedStart = $this->_now();

        return $this->_currentPlanet;
    }

    public function appendQueue($shipId, $qty)
    {
        global $reslist;

        if (bccomp($qty, 0) <= 0) {
            return $this;
        }

        if (!in_array($shipId, $reslist[Element::TYPE_SHIP]) && !in_array($shipId, $reslist[Element::TYPE_DEFENSE])) {
            return $this;
        }

        if (!$this->checkAvailability($shipId)) {
            return $this;
        }

        $qty = $this->_checkMaximumQuantity($shipId, $qty);

        if (MAX_FLEET_OR_DEFS_PER_ROW > 0 && bccomp($qty, MAX_FLEET_OR_DEFS_PER_ROW) > 0) {
            $qty = MAX_FLEET_OR_DEFS_PER_ROW;
        }

        $resourcesUsed = $this->_updateResources($shipId, $qty);
        $buildTime = $this->getBuildTime($shipId, $qty);

        $this->_queue[] = array(
            'ship_id'    => $shipId,
            'qty'        => $qty,
            'created_at' => $this->_now(),
            'updated_at' => $this->_now()
            );

        foreach ($this->_resourcesTypes as $resourceType) {
            if(isset($this->_currentPlanet[$resourceType]) && isset($resourcesUsed[$resourceType])){
                $this->_currentPlanet[$resourceType] = bcsub($this->_currentPlanet[$resourceType], $resourcesUsed[$resourceType]);
            }
        }

        return $this;
    }

    public function updateQueue()
    {
        global $resource;

        $elapsedTime = $this->_now() - $this->_currentPlanet['b_hangar'];

        foreach ($this->_queue as $id => &$element) {
            $buildTime = $this->getBuildTime($element['ship_id'], $element['qty']);

            if ($elapsedTime >= $buildTime) {
                $this->_currentPlanet[$resource[$element['ship_id']]] = bcadd($this->_currentPlanet[$resource[$element['ship_id']]], $element['qty']);
                $this->_built[(int) $element['ship_id']] = ($this->_built[(int) $element['ship_id']] ?? 0) + (int) $element['qty'];
                $elapsedTime -= $buildTime;
                unset($this->_queue[$id]);
                continue;
            }

            $timeRatio = $elapsedTime / $buildTime;
            $itemsBuilt = bcmul($timeRatio, $element['qty']);

            $element['updated_at'] = $this->_now();
            $element['qty'] = bcsub($element['qty'], $itemsBuilt);
            $this->_currentPlanet[$resource[$element['ship_id']]] = bcadd($this->_currentPlanet[$resource[$element['ship_id']]], $itemsBuilt);
            $this->_built[(int) $element['ship_id']] = ($this->_built[(int) $element['ship_id']] ?? 0) + (int) $itemsBuilt;
            break;
        }
        unset($element);

        return $this;
    }

    public function getQueue()
    {
        return $this->_queue;
    }

    public function checkAvailability($shipId)
    {
        global $requirements, $resource, $reslist;

        if (!isset($requirements[$shipId]) || empty($requirements[$shipId])) {
            return true;
        }

        foreach ($requirements[$shipId] as $requirement => $level) {
            if (in_array($requirement, $reslist[Element::TYPE_BUILDING]) &&
                isset($this->_currentPlanet[$resource[$requirement]]) &&
                $this->_currentPlanet[$resource[$requirement]] >= $level) {
                continue;
            } else if (in_array($requirement, $reslist[Element::TYPE_RESEARCH]) &&
                isset($this->_currentUser[$resource[$requirement]]) &&
                $this->_currentUser[$resource[$requirement]] >= $level) {
                continue;
            } else if (in_array($requirement, $reslist[Element::TYPE_DEFENSE]) &&
                isset($this->_currentPlanet[$resource[$requirement]]) &&
                $this->_currentPlanet[$resource[$requirement]] >= $level) {
                continue;
            } else if (in_array($requirement, $reslist[Element::TYPE_SHIP]) &&
                isset($this->_currentPlanet[$resource[$requirement]]) &&
                $this->_currentPlanet[$resource[$requirement]] >= $level) {
                continue;
            }
            return false;
        }
        return true;
    }

    protected function _checkMaximumQuantity($shipId, $qty)
    {
        $max = $this->getMaximumBuildableElementsCount($shipId);

        if (bccomp($qty, $max) > 0) {
            return $max;
        }

        return $qty;
    }

    public function getMaximumBuildableElementsCount($shipId)
    {
        global $pricelist, $resource;

        $resources = array(
            Element::RESOURCE_METAL,
            Element::RESOURCE_CRYSTAL,
            Element::RESOURCE_DEUTERIUM,
            Element::RESOURCE_ENERGY
            );

        $qty = 0;
        foreach ($resources as $resourceId) {
            if (isset($pricelist[$shipId]) && isset($pricelist[$shipId][$resourceId]) && $pricelist[$shipId][$resourceId] > 0) {
                $maxQty = bcdiv($this->_currentPlanet[$resourceId], $pricelist[$shipId][$resourceId]);

                if (bccomp($maxQty, $qty) > 0) {
                    $qty = $maxQty;
                }
            }
        }

        $limitedElementsQty = array(
            Element::ID_DEFENSE_SMALL_SHIELD_DOME      => array(
                'current'   => $this->_currentPlanet[$resource[Element::ID_DEFENSE_SMALL_SHIELD_DOME]],
                'requested' => $this->_currentPlanet[$resource[Element::ID_DEFENSE_SMALL_SHIELD_DOME]],
                'limit'     => 1
                ),
            Element::ID_DEFENSE_LARGE_SHIELD_DOME      => array(
                'current'   => $this->_currentPlanet[$resource[Element::ID_DEFENSE_LARGE_SHIELD_DOME]],
                'requested' => $this->_currentPlanet[$resource[Element::ID_DEFENSE_LARGE_SHIELD_DOME]],
                'limit'     => 1
                ),
            Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE  => array(
                'current'   => $this->_currentPlanet[$resource[Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE]],
                'requested' => $this->_currentPlanet[$resource[Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE]],
                'limit'     => $this->_currentPlanet[$resource[Element::ID_BUILDING_MISSILE_SILO]] * 10
                ),
            Element::ID_SPECIAL_INTERPLANETARY_MISSILE => array(
                'current'   => $this->_currentPlanet[$resource[Element::ID_SPECIAL_INTERPLANETARY_MISSILE]],
                'requested' => $this->_currentPlanet[$resource[Element::ID_SPECIAL_INTERPLANETARY_MISSILE]],
                'limit'     => $this->_currentPlanet[$resource[Element::ID_BUILDING_MISSILE_SILO]] * 5
                )
            );

        if (in_array($shipId, array_keys($limitedElementsQty))) {
            foreach ($this->_queue as $element) {
                if ($element['ship_id'] != $shipId) {
                    continue;
                }

                $limitedElementsQty[$shipId]['requested'] = bcadd($limitedElementsQty[$shipId]['requested'], $element['qty']);
                if (bccomp($limitedElementsQty[$shipId]['requested'], $limitedElementsQty[$shipId]['limit']) >= 0) {
                    return 0;
                }
            }
            if (bccomp($limitedElementsQty[$shipId]['current'], $limitedElementsQty[$shipId]['limit']) >= 0) {
                return 0;
            }
            if (bccomp($qty, $limitedElementsQty[$shipId]['limit']) >= 0) {
                return $limitedElementsQty[$shipId]['limit'];
            }
        }
        
        return $qty;
    }

    protected function _updateResources($shipId, $qty)
    {
        global $pricelist;

        $resourcesUsed = array();
        foreach ($this->_resourcesTypes as $resourceId) {
            if (isset($pricelist[$shipId]) && isset($pricelist[$shipId][$resourceId]) && $pricelist[$shipId][$resourceId] > 0) {
                $resourcesUsed[$resourceId] = bcmul($pricelist[$shipId][$resourceId], $qty);
            }
        }

        return $resourcesUsed;
    }

    public function getBuildTime($shipId, $qty)
    {
        global $pricelist, $resource, $reslist, $game_config;

        $scale = 30;

        $totalCost = bcmul(bcadd($pricelist[$shipId][Element::RESOURCE_METAL], $pricelist[$shipId][Element::RESOURCE_CRYSTAL]), $qty, $scale);
        $speedFactor = $game_config['game_speed'];

        $shipyardSpeedup = bcdiv(1, bcadd($this->_currentPlanet[$resource[Element::ID_BUILDING_SHIPYARD]], 1, $scale), $scale);
        $naniteSpeedup = bcpow(.5, $this->_currentPlanet[$resource[Element::ID_BUILDING_NANITE_FACTORY]], $scale);
        $structuresSpeedup = bcmul($shipyardSpeedup, $naniteSpeedup, $scale);

        $officerSpeedup = 1;
        if (in_array($shipId, $reslist[Element::TYPE_SHIP])) {
            $officerSpeedup = 1 - ($this->_currentUser['rpg_technocrat'] * .05);
        } else if (in_array($shipId, $reslist[Element::TYPE_SPECIAL])) {
            $officerSpeedup = 1 - ($this->_currentUser['rpg_technocrat'] * .05);
        } else if (in_array($shipId, $reslist[Element::TYPE_DEFENSE])) {
            $officerSpeedup = 1 - ($this->_currentUser['rpg_defender'] * .375);
        }

        $baseTime = ($totalCost / $speedFactor) * $structuresSpeedup;

        return $baseTime * $officerSpeedup * 3600;
    }
}
