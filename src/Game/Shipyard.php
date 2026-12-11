<?php

namespace Xmke\Xnova\Game;

use Xmke\Xnova\Core\Database;
use PDO;
use Xmke\Xnova\Game\Planet\PlanetUnits;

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

    /** Start time of the unit in progress (b_hangar), saved with the queue. */
    private int $_start = 0;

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

    /**
     * New instance built from the given planet, replacing the cached one: for a planet
     * just updated in memory (resources, storage, energy) that a cached instance would overwrite.
     */
    public static function reload($currentPlanet, $currentUser)
    {
        return self::$_instances[$currentPlanet['id']] = new self($currentPlanet, $currentUser);
    }

    public function __construct($currentPlanet, $currentUser)
    {
        $this->_currentPlanet = $currentPlanet;
        $this->_currentUser = $currentUser;

        $this->_queue = \Xmke\Xnova\Common\SerializedArray::decode($currentPlanet['b_hangar_id'] ?? null);
        $this->_storedQueue = isset($currentPlanet['b_hangar_id']) ? (string) $currentPlanet['b_hangar_id'] : null;
        $this->_storedStart = $currentPlanet['b_hangar'] ?? null;
        $this->_start = (int) ($currentPlanet['b_hangar'] ?? 0);

        $this->_now = time();
    }

    protected function _now()
    {
        return $this->_now;
    }

    public function save()
    {
        global $resource;

        $this->_queue = array_values($this->_queue);
        $this->_currentPlanet['b_hangar_id'] = $this->_queue === [] ? '' : serialize($this->_queue);

        // Only the units completed since the last save are written: the ships and defenses
        // tables are joined only when the queue delivered some (Planet\PlanetUnits).
        $columns = [];
        $set = '';
        $parameters = [];
        foreach (array_keys($this->_built) as $element) {
            $column = $resource[$element];
            $columns[] = $column;
            $set .= Database::identifier($column) . ' = ?, ';
            $parameters[] = (string) $this->_currentPlanet[$column];
        }

        foreach ($this->_resourcesTypes as $field) {
            $set .= "`{$field}` = ?, ";
            $parameters[] = $this->_currentPlanet[$field];
        }

        $sql = 'UPDATE ' . PlanetUnits::updateTarget($columns) . ' SET ' . $set . <<<SQL_EOF
  b_hangar_id = ?,
  b_hangar    = ?,
  last_update    = ?
  WHERE p.universe_id = {{universe}} AND p.id = ? AND b_hangar_id <=> ? AND b_hangar <=> ?
  /*save*/
SQL_EOF;
        $this->_currentPlanet['b_hangar'] = $this->_start;
        // A joined update counts the rows changed in each table.
        $saved = Database::query($sql, '', [...$parameters, $this->_currentPlanet['b_hangar_id'], $this->_start, $this->_currentPlanet['last_update'], $this->_currentPlanet['id'], $this->_storedQueue, $this->_storedStart])->rowCount() > 0;
        // Units completed by another request at the same time are not counted twice.
        if ($saved && $this->_built !== []) {
            (new \Xmke\Xnova\Game\Score\ScoreChange())->unitSet($this->_built)->apply((int) $this->_currentPlanet['id_owner']);
        }
        $this->_built = [];
        $this->_storedQueue = $this->_currentPlanet['b_hangar_id'];
        $this->_storedStart = $this->_start;

        return $this->_currentPlanet;
    }

    public function appendQueue($shipId, $qty)
    {
        global $reslist;

        $qty = (int) $qty;
        if ($qty <= 0) {
            return $this;
        }

        if (!in_array($shipId, $reslist[Element::TYPE_SHIP]) && !in_array($shipId, $reslist[Element::TYPE_DEFENSE])) {
            return $this;
        }

        if (!$this->checkAvailability($shipId)) {
            return $this;
        }

        // Never more than the resources of the planet pay for: no resource goes below zero.
        $qty = $this->_checkMaximumQuantity($shipId, $qty);

        if (MAX_FLEET_OR_DEFS_PER_ROW > 0 && $qty > MAX_FLEET_OR_DEFS_PER_ROW) {
            $qty = MAX_FLEET_OR_DEFS_PER_ROW;
        }
        if ($qty <= 0) {
            return $this;
        }

        $resourcesUsed = $this->_updateResources($shipId, $qty);

        // An empty queue starts now (b_hangar may hold the end of an old order).
        if ($this->_queue === []) {
            $this->_start = $this->_now();
        }
        $this->_queue[] = array(
            'ship_id'    => $shipId,
            'qty'        => $qty,
            'created_at' => $this->_now(),
            'updated_at' => $this->_now()
            );

        foreach ($this->_resourcesTypes as $resourceType) {
            if(isset($this->_currentPlanet[$resourceType]) && isset($resourcesUsed[$resourceType])){
                $this->_currentPlanet[$resourceType] = max(0, (float) $this->_currentPlanet[$resourceType] - $resourcesUsed[$resourceType]);
            }
        }

        return $this;
    }

    public function updateQueue()
    {
        global $resource;

        // Seconds spent since the start of the unit in progress (b_hangar).
        $elapsedTime = (float) max(0, $this->_now() - $this->_start);

        foreach ($this->_queue as $id => &$element) {
            $column = $resource[$element['ship_id']];
            $qty = (int) $element['qty'];
            $unitTime = (float) $this->getBuildTime($element['ship_id'], 1);
            $itemsBuilt = $unitTime > 0 ? min($qty, (int) floor($elapsedTime / $unitTime)) : $qty;
            if ($itemsBuilt > 0) {
                $this->_currentPlanet[$column] = (string) ((int) $this->_currentPlanet[$column] + $itemsBuilt);
                $this->_built[(int) $element['ship_id']] = ($this->_built[(int) $element['ship_id']] ?? 0) + $itemsBuilt;
                $elapsedTime -= $itemsBuilt * $unitTime;
            }
            if ($itemsBuilt === $qty) {
                unset($this->_queue[$id]);
                continue;
            }
            $element['qty'] = $qty - $itemsBuilt;
            $element['updated_at'] = $this->_now();
            break;
        }
        unset($element);

        // The time already spent on the unit in progress is kept for the next update.
        $this->_start = $this->_queue === [] ? $this->_now() : $this->_now() - (int) floor($elapsedTime);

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
        return max(0, min((int) $qty, (int) $this->getMaximumBuildableElementsCount($shipId)));
    }

    public function getMaximumBuildableElementsCount($shipId)
    {
        global $pricelist, $resource;

        // As many units as the scarcest resource pays for (energy is not a stock and costs nothing here).
        $qty = null;
        foreach ($this->_resourcesTypes as $resourceId) {
            $price = $this->_unitPrice($shipId, $resourceId);
            if ($price > 0) {
                $affordable = (int) floor(max(0.0, (float) ($this->_currentPlanet[$resourceId] ?? 0)) / $price);
                $qty = $qty === null ? $affordable : min($qty, $affordable);
            }
        }
        $qty ??= 0;

        $room = $this->remainingRoom($shipId);
        if ($room !== null) {
            $qty = min($qty, $room);
        }

        return $qty;
    }

    /**
     * Units of a limited element (shield domes: 1 each; missiles: by silo level) that may still be
     * ordered, counting those owned and those in the queue; null for elements without a limit.
     */
    public function remainingRoom($shipId): ?int
    {
        global $resource;

        $silo = (int) ($this->_currentPlanet[$resource[Element::ID_BUILDING_MISSILE_SILO]] ?? 0);
        $limits = [
            Element::ID_DEFENSE_SMALL_SHIELD_DOME => 1,
            Element::ID_DEFENSE_LARGE_SHIELD_DOME => 1,
            Element::ID_SPECIAL_ANTIBALLISTIC_MISSILE => $silo * 10,
            Element::ID_SPECIAL_INTERPLANETARY_MISSILE => $silo * 5,
        ];
        if (!isset($limits[(int) $shipId])) {
            return null;
        }
        $room = $limits[(int) $shipId] - (int) ($this->_currentPlanet[$resource[$shipId]] ?? 0);
        foreach ($this->_queue as $element) {
            if ($element['ship_id'] == $shipId) {
                $room -= (int) $element['qty'];
            }
        }
        return max(0, $room);
    }

    protected function _updateResources($shipId, $qty)
    {
        global $pricelist;

        $resourcesUsed = array();
        foreach ($this->_resourcesTypes as $resourceId) {
            $price = $this->_unitPrice($shipId, $resourceId);
            if ($price > 0) {
                $resourcesUsed[$resourceId] = $price * (int) $qty;
            }
        }

        return $resourcesUsed;
    }

    /** Price of one unit in one resource, with the sale of the universe (Sales). */
    protected function _unitPrice($shipId, string $resourceId): float
    {
        global $pricelist;

        return Sales::apply((float) ($pricelist[$shipId][$resourceId] ?? 0), Sales::discount((int) $shipId));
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
