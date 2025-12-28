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

   /* public static function cron() {
      log::add('smscisco', 'debug', 'cron()');
      self::_sendSMSASync(286, array( 0 => array("number" => "+33621783556", "message" => "essai")));
    }*/

    public static function _execSendQueue($eqLogicId, $data) {
      log::add('smscisco', 'debug', '_execSendQueue('.$eqLogicId . ',' . json_encode($data).')');
      $eqLogic = eqLogic::byId($eqLogicId);
      if ($eqLogic != NULL) {
        $eqLogic -> _sendSMS($data);
      } else {
        log::add('smscisco', 'debug', "eqLogic '" . $eqLogicId . "' not found");
      }
    }

    /*     * *********************Methode d'instance************************* */

    public function _sendSMSASync($data) {
      log::add('smscisco', 'debug', '_sendSMSASync('. json_encode($data).')');
      $queue = new queue();
      $queue->setQueueId('smsciscoSendQueue');
      $queue->setClass('smscisco');
      $queue->setFunction('_execSendQueue');
      $queue->setArguments(array($this->getId(), $data));
      $queue->save();
    }
    
    public function _sendSMS($data) {
      log::add('smscisco', 'debug', '_sendSMS('.json_encode($data).')');
      
      $timeout=config::byKey('timeout', 'smscisco');
      if ($timeout<1) $timeout=1;
      $ip = $this->getConfiguration('ip', '127.0.0.1');
      $username=$this->getConfiguration('login','none');
      $password=$this->getConfiguration('password','none');
      
      $prefixCommand="cellular ".$this->getConfiguration('cell_interface','0'). " lte sms send ";
      
      $ok=true;
      log::add('smscisco', 'debug', "Connecting to $ip via ssh ($username, ****)");
      $conn = ssh2_connect($ip, 22);
      if ($conn !== false) {
        if (ssh2_auth_password($conn, $username, $password)) {
          $stream = ssh2_shell($conn);
          if ($stream !== false) {        
            fwrite($stream, "\n");
            $loop=0;$prompt="";  
            while (true) {
              sleep(1);
              $prompt.=stream_get_contents($stream);
              $loop++;
              if (substr($prompt, -1) == "#" || $loop ==$timeout) break;
            }
            if ($loop == $timeout) {
              log::add('smscisco', 'error', 'Timeout error when sending SMS (first prompt never received): '.str_replace("\n", '\n', $prompt));
              $ok=false;
            }
            if ($ok) {
              log::add('smscisco', 'debug', 'Terminal is ready');
              fwrite($stream, "terminal monitor");
              fwrite($stream, "\n");
              $loop=0;$prompt="";  
              while (true) {
                sleep(1);
                $prompt.=stream_get_contents($stream);
                $loop++;
                if (substr($prompt, -1) == "#" || $loop ==$timeout) break;
                fwrite($stream, "\n");
              }
              if ($loop == $timeout) {
                log::add('smscisco', 'error', 'Timeout error when sending SMS (no feedback from terminal): '.str_replace("\n", '\n', $prompt));
                $ok=false;
              }
            }
            if ($ok) {
              log::add('smscisco', 'debug', 'Terminal monitor is enabled');
              foreach ($data as $sms) {
                //removing starting+ if any
                if (substr($sms["number"],0,1)=="+") $sms["number"]=substr($sms["number"],1);
                $command=$prefixCommand.$sms["number"]." ".$sms["message"];
                $command=str_replace("?", chr(22)."?", $command);
                $command=str_replace("\r", "", $command);
                $command=str_replace("\n", " ", $command);
                fwrite($stream, $command);
                fwrite($stream, "\n");
                $loop=0;$prompt="";   
                while (true) {
                  sleep(1);
                  $prompt.=stream_get_contents($stream);
                  $loop++;
                  if (strpos($prompt, "OUTGOING_SMS_SENT" ) !== false || $loop == $timeout) break;
                }
                if ($loop == $timeout) {
                  log::add('smscisco', 'error', 'Timeout error when sending SMS (no feedback after sending SMS): '.str_replace("\n", '\n', $prompt));
                  $ok=false;
                  break;
                }
                log::add('smscisco', 'info', 'SMS to +'.$sms["number"].' has been sent: '.$sms["message"]);
              }
            }
            fclose($stream);
          } else $ok=false;
        } else $ok=false;
        ssh2_disconnect($conn);         
      } else $ok=false;
      
      return $ok;
    }
    
    public function preSave() {
      if ($this->getConfiguration('allowUnknownOrigin', 0) == 0) {
        $this->setConfiguration('autoAddNewNumber', 0);
      }
    }
    
    public function postSave() {
      $signal = $this->getCmd(null, 'radio_signal');
      if (!is_object($signal)) {
        $signal = new smsciscoCmd();
        $signal->setEqLogic_id($this->getId());
        $signal->setLogicalId('radio_signal');
        $signal->setIsVisible(0);
        $signal->setName(__('Signal', __FILE__));
        $signal->setType('info');
        $signal->setSubType('numeric');
        $signal->save();      
      }
      
      $network = $this->getCmd(null, 'network_network');
      if (!is_object($network)) {
        $network = new smsciscoCmd();
        $network->setEqLogic_id($this->getId());
        $network->setLogicalId('network_network');
        $network->setIsVisible(0);
        $network->setName(__('Réseau', __FILE__));
        $network->setType('info');
        $network->setSubType('string');
        $network->save();      
      }    
      
      $sms = $this->getCmd(null, 'sms');
      if (!is_object($sms)) {
        $sms = new smsciscoCmd();
        $sms->setEqLogic_id($this->getId());
        $sms->setLogicalId('sms');
        $sms->setIsVisible(0);
        $sms->setName(__('Message', __FILE__));
        $sms->setType('info');
        $sms->setSubType('string');
        $sms->save();
      }
      
      $sender = $this->getCmd(null, 'sender');
      if (!is_object($sender)) {
        $sender = new smsciscoCmd();
        $sender->setEqLogic_id($this->getId());
        $sender->setLogicalId('sender');
        $sender->setIsVisible(0);
        $sender->setName(__('Expediteur', __FILE__));
        $sender->setType('info');
        $sender->setSubType('string');
        $sender->save();      
      }
      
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
      'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ä' => 'A', 'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', '@' => 'a',
      'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', '€' => 'E',
      'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
      'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Ö' => 'O', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o',
      'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'µ' => 'u',
      'Œ' => 'Oe', 'œ' => 'oe',
      '$' => 'S',
      'ç' => 'c'
      );
      //return preg_replace('#[^A-Za-z0-9 \n\.\'=\*:]+#', '', strtr($_message, $caracteres));
      return strtr($_message, $caracteres);
    }
    
    /*     * *********************Methode d'instance************************* */
    
    public function dontRemoveCmd() {
      return false;
    }
    
    public function preSave() {
      if ($this->getSubtype() == 'message' && $this->getLogicalId() != 'send_to_custom_number') {
        $this->setDisplay('title_disable', 1);
      }
    }
    
    public function execute($_options = null) {
      log::add('smscisco', 'debug', 'execute('.json_encode($_options).')');    
      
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
      $messages = preg_split('/\r?\n/', $message);
      foreach ($messages as $message_split1) {
        $message_split1s = str_split($message_split1, 140);
        foreach ($message_split1s as $message_split2) {        
          $values[] = array('number' => $number, 'message' => $message_split2);
        }
      }
      if (!isset($_options['number'])) {
        $phonenumbers = explode(';', $this->getConfiguration('phonenumber'));
        if (is_array($phonenumbers) && count($phonenumbers) > 1) {
          $tmp_values = array();
          foreach ($values as $value) {
            foreach ($phonenumbers as $phonenumber) {
              if (is_array($value)) {
                $tmp_values[] = array('number' => $phonenumber, 'message' => $value['message']);
              }
            }
          }
          $values = $tmp_values;
        }
      }
      
      if (is_array($values)) {
        $theEqLogic = $this->getEqLogic();
        $theEqLogic->_sendSMSAsync($values);
        /* 
          foreach ($values as $value) {
          $socket = socket_create(AF_INET, SOCK_STREAM, 0);
          socket_connect($socket, '127.0.0.1', config::byKey('socketport', 'sms'));
          socket_write($socket, $value, strlen($value));
          socket_close($socket);
          }
        */
        //to do
      }
    }
    
  }
