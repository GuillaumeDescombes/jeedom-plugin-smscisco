<?php

/* This file is part of Jeedom.
*
* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Jeedom is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
*/

/* * ***************************Includes********************************* */

class smscisco extends eqLogic {
	/*     * ***********************Methode static*************************** */

	/*     * *********************Methode d'instance************************* */
	public function preSave() {
		if ($this->getConfiguration('allowUnknownOrigin', 0) == 0) {
			$this->setConfiguration('autoAddNewNumber', 0);
		}
	}

	public function postSave() {
		$signal = $this->getCmd(null, 'signal');
		if (!is_object($signal)) {
			$signal = new smsciscoCmd();
			$signal->setEqLogic_id($this->getId());
			$signal->setLogicalId('signal');
			$signal->setIsVisible(0);
			$signal->setName(__('Signal', __FILE__));
		}
		$signal->setType('info');
		$signal->setSubType('numeric');
		$signal->save();

		$sms = $this->getCmd(null, 'sms');
		if (!is_object($sms)) {
			$sms = new smsciscoCmd();
			$sms->setEqLogic_id($this->getId());
			$sms->setLogicalId('sms');
			$sms->setIsVisible(0);
			$sms->setName(__('Message', __FILE__));
		}
		$sms->setType('info');
		$sms->setSubType('string');
		$sms->save();

		$sender = $this->getCmd(null, 'sender');
		if (!is_object($sender)) {
			$sender = new smsciscoCmd();
			$sender->setEqLogic_id($this->getId());
			$sender->setLogicalId('sender');
			$sender->setIsVisible(0);
			$sender->setName(__('Expediteur', __FILE__));
		}
		$sender->setType('info');
		$sender->setSubType('string');
		$sender->save();

		$customNumber = $this->getCmd(null, 'send_to_custom_number');
		if (!is_object($customNumber)) {
			$customNumber = new smsCmd();
			$customNumber->setEqLogic_id($this->getId());
			$customNumber->setLogicalId('send_to_custom_number');
			$customNumber->setIsVisible(0);
			$customNumber->setName(__('Envoyer message à', __FILE__));
			$customNumber->setType('action');
			$customNumber->setSubType('message');
			$customNumber->setDisplay('title_placeholder', __('Numéro', __FILE__));
			$customNumber->save();
		}
	}
}

class smsciscoCmd extends cmd {
	/*     * *************************Attributs****************************** */

	/*     * ***********************Methode static*************************** */

	public static function cleanSMS($_message) {
		$caracteres = array(
			'À' => 'a', 'Á' => 'a', 'Â' => 'a', 'Ä' => 'a', 'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', '@' => 'a',
			'È' => 'e', 'É' => 'e', 'Ê' => 'e', 'Ë' => 'e', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', '€' => 'e',
			'Ì' => 'i', 'Í' => 'i', 'Î' => 'i', 'Ï' => 'i', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
			'Ò' => 'o', 'Ó' => 'o', 'Ô' => 'o', 'Ö' => 'o', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o',
			'Ù' => 'u', 'Ú' => 'u', 'Û' => 'u', 'Ü' => 'u', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'µ' => 'u',
			'Œ' => 'oe', 'œ' => 'oe',
			'$' => 's'
		);
		return preg_replace('#[^A-Za-z0-9 \n\.\'=\*:]+#', '', strtr($_message, $caracteres));
	}

	/*     * *********************Methode d'instance************************* */

	public function dontRemoveCmd() {
		if ($this->getLogicalId() == 'signal') {
			return true;
		}
		return false;
	}

	public function preSave() {
		if ($this->getSubtype() == 'message' && $this->getLogicalId() != 'send_to_custom_number') {
			$this->setDisplay('title_disable', 1);
		}
	}

	public function execute($_options = null) {
		$number = $this->getConfiguration('phonenumber');
		if ($this->getLogicalId() == 'send_to_custom_number' && isset($_options['title'])) {
			$number = $_options['title'];
		}
		if (isset($_options['number'])) {
			$number = $_options['number'];
		}
		if (isset($_options['answer'])) {
			$_options['message'] .= ' (' . implode(';', $_options['answer']) . ')';
		}
		$values = array();
		if (isset($_options['message']) && $_options['message'] != '') {
			$message = trim($_options['message']);
		} else {
			$message = trim($_options['title'] . ' ' . $_options['message']);
		}
         	$message = self::cleanSMS(trim($message), true);
		$messages = str_split($message, 140);
		foreach ($messages as $message_split) {
			$values[] = json_encode(array('apikey' => jeedom::getApiKey('smscisco'), 'number' => $number, 'message' => $message_split));
		}
		if (!isset($_options['number'])) {
			$phonenumbers = explode(';', $this->getConfiguration('phonenumber'));
			if (is_array($phonenumbers) && count($phonenumbers) > 1) {
				$tmp_values = array();
				foreach ($values as $value) {
					$value = json_decode($value, true);
					foreach ($phonenumbers as $phonenumber) {
						if (is_array($value)) {
							$tmp_values[] = json_encode(array('apikey' => jeedom::getApiKey('smscisco'), 'number' => $phonenumber, 'message' => $value['message']));
						}
					}
				}
				$values = $tmp_values;
			}
		}
/*
		foreach ($values as $value) {
			$socket = socket_create(AF_INET, SOCK_STREAM, 0);
			socket_connect($socket, '127.0.0.1', config::byKey('socketport', 'sms'));
			socket_write($socket, $value, strlen($value));
			socket_close($socket);
		}*/
	}
}
