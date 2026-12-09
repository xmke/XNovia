<?php
/**
 * This file is part of XNova:Legacies
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @see http://www.xnova-ng.org/
 *
 * Copyright (c) 2009-Present, XNova Support Team <http://www.xnova-ng.org>
 * All rights reserved.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 *                                --> NOTICE <--
 *  This file is part of the core development branch, changing its contents will
 * make you unable to use the automatic updates manager. Please refer to the
 * documentation for further information about customizing XNova.
 *
 */

$lang['ins_appname']      = "XNova";
$lang['ins_tx_state']     = "Passo";
$lang['ins_tx_sys']       = "Sistema di Gestione";
$lang['ins_btn_next']     = "Seguente";
$lang['ins_btn_inst']     = "Installazione";
$lang['ins_btn_creat']    = "Crea";
$lang['ins_btn_login']    = "Connessione";
$lang['ins_btn_prev']     = "Precedente";

$lang['ins_mnu_intro']    = "Introduzione";
$lang['ins_mnu_inst']     = "Installa";
$lang['ins_mnu_goto']     = "Trasferimenti";
$lang['ins_mnu_upgr']     = "Ultimo giocatore";
$lang['ins_mnu_quit']     = "esci";

$lang['ins_error']        = "Errore";
$lang['ins_error1']       = "La connessione al database e&grave fallita;";
$lang['ins_error2']       = "Il file config.php non puO&grave essere sostituito";
$lang['ins_error_trigger_binlog'] = "Il server del database ha rifiutato di creare i trigger perché il log binario è attivo. L'installazione è stata annullata. Chiedi al suo amministratore di impostare log_bin_trust_function_creators = 1 (MySQL e MariaDB) e riprova l'installazione.";
$lang['ins_error_schema_permissions'] = "L'account del database non ha i privilegi necessari per installare lo schema. L'installazione è stata annullata. Verifica i privilegi CREATE, ALTER, INDEX, TRIGGER e REFERENCES e riprova l'installazione.";
$lang['ins_error_schema'] = "Installazione non riuscita (errore del database %d): è stata annullata. Controlla il log PHP e riprova l'installazione.";
$lang['ins_error_server_version'] = "%s non è supportato. Il gioco richiede %s o una versione successiva.";
$lang['ins_error3'] = "Compila tutti i campi dell'account amministratore.";
$lang['ins_error_tables_exist'] = "Nel database esistono già tabelle con questo prefisso. Scegli un altro prefisso o svuota il database, poi riprova l'installazione.";

$lang['ins_btn_retry'] = "Torna al modulo";
$lang['ins_log_title'] = "Avanzamento dell'installazione";
$lang['ins_log_check'] = "Verifica del database";
$lang['ins_log_schema'] = "Installazione dello schema del database";
$lang['ins_log_connect'] = "Connessione al database";
$lang['ins_log_server'] = "Verifica della versione del server (%s)";
$lang['ins_log_prefix'] = "Verifica che nessuna tabella inizi con il prefisso \"%s\"";
$lang['ins_log_create_table'] = "Creazione della tabella %s";
$lang['ins_log_alter_table'] = "Aggiornamento della tabella %s";
$lang['ins_log_rename_table'] = "Ridenominazione della tabella %s";
$lang['ins_log_drop_table'] = "Eliminazione della tabella %s";
$lang['ins_log_create_view'] = "Creazione della vista %s";
$lang['ins_log_drop_view'] = "Eliminazione della vista %s";
$lang['ins_log_create_trigger'] = "Creazione del trigger %s";
$lang['ins_log_drop_trigger'] = "Eliminazione del trigger %s";
$lang['ins_log_create_index'] = "Creazione dell'indice %s";
$lang['ins_log_insert_into'] = "Scrittura dei dati della tabella %s";
$lang['ins_log_finish'] = "Completamento dell'installazione";
$lang['ins_log_admin'] = "Creazione dell'account amministratore %s";
$lang['ins_log_config'] = "Scrittura del file config.php";
$lang['ins_log_rollback'] = "Annullamento dell'installazione";
$lang['ins_log_remove_config'] = "Eliminazione del file config.php";
$lang['ins_log_done'] = "L'installazione è completata.";
$lang['ins_log_unexpected'] = "L'installazione si è interrotta in modo imprevisto. Controlla il log PHP e riprova l'installazione.";

$lang['ins_tx_welco']     = "Benvenuti alla installazione di XNova";
$lang['ins_tx_intr1']     = "Il progetto XNova ti permette di installare un clone quasi perfetto ogame";
$lang['ins_tx_intr2']     = "Il progetto XNova è libero, gratuito ed open source. Grazie di non fare un uso commerciale";
$lang['ins_tx_intr3']     = "In segno di rispetto per il team che sviluppa questo progetto, siete pregati di non rimuovere il materiale protetto da copyright dai file sorgente.";
$lang['ins_tx_inst1']     = "Il file config.php deve essere CHMOD 777";
$lang['ins_tx_inst2'] = "È necessario disporre di un database MySQL (8.0 o successivo) o MariaDB (10.6 o successivo). L'account del database deve avere i privilegi CREATE, ALTER, INDEX, TRIGGER e REFERENCES.";
$lang['ins_tx_inst3']     = "È necessario compilare correttamente il modulo sottostante per continuare l'installazione: ";
$lang['ins_tx_acc1']      = "Si sta per creare un account amministratore ";
$lang['ins_tx_acc2']      = "Compila il modulo con le informazioni account: ";
$lang['ins_tx_goto1']     = "Scegliendo questa metodo  d'installazione, potrete trasformare una banca dati in un database XNova UGamela";
$lang['ins_tx_goto2']     = "Questo funziona, ma è preferibile ad una installazione completa di XNova";
$lang['ins_tx_goto3']     = "Si prende un rischio da trasformare il database, fare un backup prima! ";
$lang['ins_tx_goto4']     = "Occorre aver già installato UGamela ";
$lang['ins_tx_goto5']     = "Compila il modulo sottostante con informazioni esatte dal database di cui è stato installato UGamela. Se si è sbagliato, il rookeries trasferimento: ";
$lang['ins_tx_done1']     = "Il database è installato! ";
$lang['ins_tx_done2']     = "L'account Administrator è stato creato correttamente! ";
$lang['ins_tx_done3']     = "Si consiglia di rimuovere la cartella <i> installa </ i> se non hai bisogno di installazione!";
$lang['ins_tx_done4']     = "Il trasferimento è stato fatto correttamente! ";

$lang['ins_form_language'] = "Lingua del server";
$lang['ins_tx_language']  = "La lingua del programma di installazione e la lingua predefinita di ogni nuovo giocatore.";
$lang['ins_form_server']  = "Server SQL";
$lang['ins_form_db']      = "Database";
$lang['ins_form_prefix']  = "Tabelle prefisso";
$lang['ins_form_login']   = "Login";
$lang['ins_form_pass']    = "Password";
$lang['ins_form_install'] = "Installa";

$lang['ins_acc_user']     = "Pseudo";
$lang['ins_acc_pass']     = "Password";
$lang['ins_acc_email']    = "Adresse e-Mail";
$lang['ins_acc_planet']   = "Pianeta madre";

?>