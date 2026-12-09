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
$lang['ins_tx_state']     = "Step";
$lang['ins_tx_sys']       = "System management";
$lang['ins_btn_next']     = "Next";
$lang['ins_btn_inst']     = "Install";
$lang['ins_btn_creat']    = "Create";
$lang['ins_btn_login']    = "Log in";
$lang['ins_btn_prev']     = "Previous";

$lang['ins_mnu_intro']    = "Introduction";
$lang['ins_mnu_inst']     = "Install";
$lang['ins_mnu_goto']     = "Transfer";
$lang['ins_mnu_upgr']     = "Update";
$lang['ins_mnu_quit']     = "Quit";

$lang['ins_error']        = "Error";
$lang['ins_error1']       = "The connection to the database failed.";
$lang['ins_error2']       = "The config.php file could not be written.";
$lang['ins_error_trigger_binlog'] = "The database server refused to create the triggers because binary logging is enabled. The installation was rolled back. Ask its administrator to set log_bin_trust_function_creators = 1 (MySQL and MariaDB), then retry the installation.";
$lang['ins_error_schema_permissions'] = "The database account lacks schema installation permissions. The installation was rolled back. Check the CREATE, ALTER, INDEX, TRIGGER and REFERENCES privileges, then retry the installation.";
$lang['ins_error_schema'] = "The installation failed (database error %d) and was rolled back. Check the PHP log, then retry the installation.";
$lang['ins_error_server_version'] = "%s is not supported. The game needs %s or later.";
$lang['ins_error3'] = "Fill in every field of the administrator account.";
$lang['ins_error_tables_exist'] = "Tables with this prefix already exist in the database. Choose another prefix or empty the database, then retry the installation.";

$lang['ins_btn_retry'] = "Back to the form";
$lang['ins_log_title'] = "Installation progress";
$lang['ins_log_check'] = "Checking the database";
$lang['ins_log_schema'] = "Installing the database schema";
$lang['ins_log_connect'] = "Connecting to the database";
$lang['ins_log_server'] = "Checking the server version (%s)";
$lang['ins_log_prefix'] = "Checking that no table starts with the prefix \"%s\"";
$lang['ins_log_create_table'] = "Creating table %s";
$lang['ins_log_alter_table'] = "Updating table %s";
$lang['ins_log_rename_table'] = "Renaming table %s";
$lang['ins_log_drop_table'] = "Dropping table %s";
$lang['ins_log_create_view'] = "Creating view %s";
$lang['ins_log_drop_view'] = "Dropping view %s";
$lang['ins_log_create_trigger'] = "Creating trigger %s";
$lang['ins_log_drop_trigger'] = "Dropping trigger %s";
$lang['ins_log_create_index'] = "Creating index %s";
$lang['ins_log_insert_into'] = "Writing the data of table %s";
$lang['ins_log_finish'] = "Finishing the installation";
$lang['ins_log_admin'] = "Creating the administrator account %s";
$lang['ins_log_config'] = "Writing the config.php file";
$lang['ins_log_rollback'] = "Rolling back the installation";
$lang['ins_log_remove_config'] = "Removing the config.php file";
$lang['ins_log_done'] = "The installation is complete.";
$lang['ins_log_unexpected'] = "The installation stopped unexpectedly. Check the PHP log, then retry the installation.";

$lang['ins_tx_welco']     = "Welcome to the XNova installation";
$lang['ins_tx_intr1']     = "The XNova project lets you install your own space strategy game.";
$lang['ins_tx_intr2']     = "The XNova project is free and open source. Please do not use it commercially.";
$lang['ins_tx_intr3']     = "Out of respect for the development team of this project, please do not remove the copyright notices from the source files.";
$lang['ins_tx_inst1']     = "The config.php file must be writable (CHMOD 666).";
$lang['ins_tx_inst2'] = "You need a MySQL (8.0 or later) or MariaDB (10.6 or later) database. The database account needs the CREATE, ALTER, INDEX, TRIGGER and REFERENCES privileges.";
$lang['ins_tx_inst3']     = "Fill in the following form to continue the installation:";
$lang['ins_tx_acc1']      = "You are about to create an administrator account.";
$lang['ins_tx_acc2']      = "Fill in the following form with the account details:";
$lang['ins_tx_goto1']     = "With this installation method, you turn a UGamela database into an XNova database.";
$lang['ins_tx_goto2']     = "This option works, but a full XNova installation is still preferable.";
$lang['ins_tx_goto3']     = "Converting your database is risky: make a backup first!";
$lang['ins_tx_goto4']     = "UGamela must already be installed.";
$lang['ins_tx_goto5']     = "Fill in the following form with the exact details of the database where UGamela is installed. If they are wrong, the transfer will fail:";
$lang['ins_tx_done1']     = "The database was installed!";
$lang['ins_tx_done2']     = "The administrator account was created!";
$lang['ins_tx_done3']     = "You should delete the <i>install</i> folder if you no longer need the installer!";
$lang['ins_tx_done4']     = "The transfer was completed!";

$lang['ins_form_language'] = "Server language";
$lang['ins_tx_language']  = "The language of the installer and the default language of every new player.";
$lang['ins_form_server']  = "SQL server";
$lang['ins_form_db']      = "Database";
$lang['ins_form_prefix']  = "Table prefix";
$lang['ins_form_login']   = "Username";
$lang['ins_form_pass']    = "Password";
$lang['ins_form_install'] = "Install";

$lang['ins_acc_user']     = "Username";
$lang['ins_acc_pass']     = "Password";
$lang['ins_acc_email']    = "E-mail address";
$lang['ins_acc_planet']   = "Home planet";

?>
