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
  require_once dirname(__FILE__) . "/../../../../core/php/core.inc.php";
  
  //Un3vY7JVsBh0m4IJqtpDegD1eS4Ew5kN5raOWSTQOt7O5eFagA4D6r0bzlALyTb3
  
  function parseCiscoCellularCommands(array $data, string $output): array {    
    $lines = preg_split('/\r?\n/', trim($output));
    $parsingCells = false;
    
    foreach ($lines as $line) {
      $line = trim($line);
      
      // Detect start of the cell list
      if (preg_match('/Idx\s+PCI/i', $line)) {
        $parsingCells = true;
        continue;
      }
      // Parse nearby cell entries
      if ($parsingCells && preg_match('/^(\d+)\s+(\d+)/', $line, $m)) {
        $data['nearby_cells']['value'][] = [
        'index' => (int)$m[1],
        'pci'   => (int)$m[2],
        ];
        continue;
      }      
      // Stop parsing cells when encountering an empty line or next block
      if ($parsingCells && $line === '') {
        $parsingCells = false;
      }
      
      // Generic key/value extractions
      $found=false;
      foreach ($data as $key => $field) {
        //if (!is_null($data[$key]['value'])) continue;
        switch ($field['type']) {
          case 'string':
          if (preg_match('/'.$field['header'].'[^=]*\s*=\s*(.*)/i', $line, $m)) {
            $data[$key]['value'] = trim($m[1]);
            $found=true;
          }
          break;
          case 'num':
          if (preg_match('/'.$field['header'].'[^=]*\s*=\s*(-?\d+)\s*(.*)/i', $line, $m)) {
            $data[$key]['value'] = (float) $m[1];
            $data[$key]['unit'] = trim($m[2]);
            $found=true;
          }
          break;
          case 'array':
          //do nothing
          $found=true;
          break;
        }
        if ($found) break;
      }
    }
    
    return $data;
  }
  
  function parseCiscoCellularRadioOutput(string $output): array {
    $data = [
    'radio_power_mode' => [ 'header' => 'Radio power mode', 'type' => 'string', 'value' => null],
    'lte_rx_channel' => [ 'header' => 'LTE Rx Channel Number', 'type' => 'num', 'value' => null],
    'lte_tx_channel' => [ 'header' => 'LTE Tx Channel Number', 'type' => 'num', 'value' => null],
    'lte_band' => [ 'header' => 'LTE Band', 'type' => 'num', 'value' => null],
    'lte_bandwidth' => [ 'header' => 'LTE Bandwidth', 'type' => 'num', 'value' => null],
    'rssi' => [ 'header' => 'Current RSSI', 'type' => 'num', 'value' => null],
    'rsrp' => [ 'header' => 'Current RSRP', 'type' => 'num', 'value' => null],
    'rsrq' => [ 'header' => 'Current RSRQ', 'type' => 'num', 'value' => null],
    'snr' => [ 'header' => 'Current SNR', 'type' => 'num', 'value' => null],
    'physical_cell_id' => [ 'header' => 'Physical Cell Id', 'type' => 'num', 'value' => null],
    'nearby_cells' => [ 'header' => 'Idx\s+PCI', 'type' => 'array', 'value' => []],
    'rat_selected' => [ 'header' => 'Radio Access Technology\(RAT\) Selected', 'type' => 'string', 'value' => null],
    'network_change_event' => [ 'header' => 'Network Change Event', 'type' => 'string', 'value' => null]
    ];
    
    return parseCiscoCellularCommands($data, $output);
  }
  
  function parseCiscoCellularNetworkOutput(string $output): array {
    $data = [
    'time' => [ 'header' => 'Current System Time', 'type' => 'string', 'value' => null],
    'status' => [ 'header' => 'Current Service Status', 'type' => 'string', 'value' => null],
    'service' => [ 'header' => 'Current Service', 'type' => 'string', 'value' => null],
    'roaming_status' => [ 'header' => 'Current Roaming Status', 'type' => 'string', 'value' => null],
    'network_selection_mode' => [ 'header' => 'Network Selection Mode', 'type' => 'string', 'value' => null],
    'network_MTU' => [ 'header' => 'MTU', 'type' => 'string', 'value' => null],
    'mobile_country_code' => [ 'header' => 'Mobile Country Code', 'type' => 'num', 'value' => null],
    'mobile_network_code' => [ 'header' => 'Mobile Network Code', 'type' => 'num', 'value' => null],
    'network' => [ 'header' => 'Network', 'type' => 'string', 'value' => null],
    'ps_domain_status' => [ 'header' => 'Packet switch domain', 'type' => 'string', 'value' => null],
    'system_mode' => [ 'header' => 'System Mode', 'type' => 'string', 'value' => null],
    'lte_carrier_aggregation_status' => [ 'header' => 'LTE Carrier Aggregation state', 'type' => 'string', 'value' => null],
    'registrations_status' => [ 'header' => 'Registration state', 'type' => 'string', 'value' => null],
    'emm_status' => [ 'header' => 'EMM Sub State', 'type' => 'string', 'value' => null],
    'tracking_area_code' => [ 'header' => 'Tracking Area Code', 'type' => 'num', 'value' => null],
    'cell_id' => [ 'header' => 'Cell ID', 'type' => 'num', 'value' => null]
    ];
    
    return parseCiscoCellularCommands($data, $output);
  }  
  
  function normalize($value, $min, $max) {
    if ($value < $min) return 0;
    if ($value > $max) return 1;
    return ($value - $min) / ($max - $min);
  }
  
  function computeRadioScore(array $data): float {
    $norm_rssi = normalize($data['rssi']['value'], -100, -60);   // dBm
    $norm_rsrp = normalize($data['rsrp']['value'], -120, -80);   // dBm
    $norm_rsrq = normalize($data['rsrq']['value'], -15, -5);     // dB
    $norm_snr  = normalize($data['snr']['value'], 0, 20);        // dB
    
    $w_rsrp = 0.40;
    $w_snr  = 0.30;
    $w_rsrq = 0.20;
    $w_rssi = 0.10;
    
    $score =
    $norm_rsrp * $w_rsrp +
    $norm_snr  * $w_snr +
    $norm_rsrq * $w_rsrq +
    $norm_rssi * $w_rssi;
    
    return round($score * 20, 1);
  }  
  
  function parseCiscoSMSView (string $output): array {
    $output = str_replace("\r", '', $output);
    $output = str_replace("\n", '', $output);
    $smsBlocks = preg_split('/-{5,}\s*/', trim($output));
    $smsDataList = [];
    foreach ($smsBlocks as $block) {
      $block=trim($block);
      if (substr($block,0,6) != "SMS ID") continue;
      preg_match('/FROM:\s*([0-9+]+)/', $block, $fromMatch);
      preg_match('/CONTENT:\s*(.+)/', $block, $contentMatch);
      $from = $fromMatch[1] ?? 'Unknown';
      //convert to full E164
      if (substr($from,0,2)=="00") $from=substr($from,2);
      if (substr($from,0,1)!="+") $from="+".$from;
      $content = $contentMatch[1] ?? '--Empty--';
      $smsDataList[] = [
      'FROM' => $from,
      'BODY' => $content,
      'value' => "from '$from' - '$content'"
      ];
    }
    return $smsDataList;
  }  
  
  /**
    * Handle sms message when smsCmd has been found. It will check for interaction and then update 'sms' & 'sender' cmd on the eqLogic
    *
    * @param smsCmd $cmd
    * @param string $number
    * @param string $message
    * @return void
  */
  function handleMessage($cmd, $number, $message) {
    $eqLogic = $cmd->getEqlogic();
    if ($eqLogic->getConfiguration('disableInteract', '0') == '0') {
      $params = array('plugin' => 'smscisco');
      if ($cmd->getConfiguration('user') != '') {
        $user = user::byId($cmd->getConfiguration('user'));
        if (is_object($user)) {
          $params['profile'] = $user->getLogin();
        }
      }
      $parameters['reply_cmd'] = $cmd;
      $reply = interactQuery::tryToReply($message, $params);
      if (trim($reply['reply']) != '') {
        $cmd->execute(array('title' => $reply['reply'], 'message' => '', 'number' => $number));
        //log::add('smscisco', 'info', "Response:".$reply['reply']);
      }
      } else {
      log::add('smscisco', 'debug', "Interaction are disabled.");
    }
    $eqLogic->checkAndUpdateCmd('sms', $message);
    $eqLogic->checkAndUpdateCmd('sender', $cmd->getName());
  }  
  
  
  if (!jeedom::apiAccess(init('apikey'), 'smscisco')) {
    echo __('You are not allowed to do this action (invalid API KEY)', __FILE__);
    die();
  }
  if (init('test') != '') {
    echo 'OK';
    die();
  }
  
  $command = init('command');
  if ($command == '') {
    echo __('You are not allowed to do this action (command is not defined)', __FILE__);
    die();
  }
  
  $from = strtoupper(init('from'));
  if ($from == '') {
    echo __('You are not allowed to do this action (from is not defined)', __FILE__);
    die();
  }
  
  $theEqLogic=Null;
  foreach (eqLogic::byType('smscisco') as $eqLogic) {
    if (strtoupper($eqLogic->getConfiguration('ip', '')) == $from) {
      log::add('smscisco', 'debug', "found eqlogic for ip = '$from'");
      $theEqLogic = $eqLogic;
      break;
    }
  }
  if ($theEqLogic==NULL) {
    echo __('You are not allowed to do this action (eqLogic is not found)', __FILE__);
    die();
  }
  
  if ($command == "get_tclscript1") {
    /*
      # ==========================================================
      # Script Tcl utilisant la librairie HTTP Cisco IOS-XE
      # Envoie le resultat d'une commande en POST
      # ==========================================================
      
      source "tmpsys:lib/tcl/http.tcl"
      
      set url "http://192.168.130.1/SMS/info.php?api=12345FRED&command=show_radio"
      set cmd "show cellular 0/1/0 radio"
      set output [exec $cmd]
      set token [http::geturl $url -type "text/plain" -query $output]
      set response [http::data $token]
      http::cleanup $token
      puts -nonewline "show (...) radio - HTTP response: $response; "
      
      set url "http://192.168.130.1/SMS/info.php?api=12345FRED&command=show_network"
      set cmd "show cellular 0/1/0 network"
      set output [exec $cmd]
      set token [http::geturl $url -type "text/plain" -query $output]
      set response [http::data $token]
      http::cleanup $token
      puts -nonewline "show (...) network - HTTP response: $response."
    */
    echo '# ==========================================================', PHP_EOL;
    echo '# Script Tcl utilisant la librairie HTTP Cisco IOS-XE', PHP_EOL;
    echo '# Envoie le resultat d\'une commande en POST', PHP_EOL;
    echo '# ==========================================================', PHP_EOL;
    echo PHP_EOL;
    echo 'source "tmpsys:lib/tcl/http.tcl"', PHP_EOL;
    echo PHP_EOL;
    echo 'set url "'.network::getNetworkAccess().'/plugins/smscisco/core/php/jeeSMSCISCO.php?apikey='.jeedom::getApiKey('smscisco').'&command=show_radio&from='.$eqLogic->getConfiguration('ip', '127.0.0.1').'"', PHP_EOL;
    echo 'set cmd "show cellular '.$eqLogic->getConfiguration('cell_interface', '0').' radio"', PHP_EOL;
    echo 'set output [exec $cmd]', PHP_EOL;
    echo 'set token [http::geturl $url -type "text/plain" -query $output]', PHP_EOL;
    echo 'set response [http::data $token]', PHP_EOL;
    echo 'http::cleanup $token', PHP_EOL;
    echo 'puts -nonewline "show (...) radio - HTTP response: $response; "', PHP_EOL;
    echo PHP_EOL;
    echo 'set url "'.network::getNetworkAccess().'/plugins/smscisco/core/php/jeeSMSCISCO.php?apikey='.jeedom::getApiKey('smscisco').'&command=show_network&from='.$eqLogic->getConfiguration('ip', '127.0.0.1').'"', PHP_EOL;
    echo 'set cmd "show cellular '.$eqLogic->getConfiguration('cell_interface', '0').' network"', PHP_EOL;
    echo 'set output [exec $cmd]', PHP_EOL;
    echo 'set token [http::geturl $url -type "text/plain" -query $output]', PHP_EOL;
    echo 'set response [http::data $token]', PHP_EOL;
    echo 'http::cleanup $token', PHP_EOL;
    echo 'puts -nonewline "show (...) network - HTTP response: $response."', PHP_EOL;    
    die();
  }
  
  if ($command == "get_tclscript2") {
    /*
      # ==========================================================
      # Script Tcl utilisant la librairie HTTP Cisco IOS-XE
      # Envoie le resultat d'une commande en POST
      # ==========================================================
      
      source "tmpsys:lib/tcl/http.tcl"
      
      set url "http://192.168.130.1/SMS/info.php?api=12345FRED&command=sms_view"
      set cmd "cellular 0/1/0 lte sms view all"
      set output [exec $cmd]
      set token [http::geturl $url -type "text/plain" -query $output]
      set response [http::data $token]
      http::cleanup $token
      puts -nonewline "cellular (...) sms view - HTTP response: $response."
    */
    echo '# ==========================================================', PHP_EOL;
    echo '# Script Tcl utilisant la librairie HTTP Cisco IOS-XE', PHP_EOL;
    echo '# Envoie le resultat d\'une commande en POST', PHP_EOL;
    echo '# ==========================================================', PHP_EOL;
    echo PHP_EOL;
    echo 'source "tmpsys:lib/tcl/http.tcl"', PHP_EOL;
    echo PHP_EOL;
    echo 'set url "'.network::getNetworkAccess().'/plugins/smscisco/core/php/jeeSMSCISCO.php?apikey='.jeedom::getApiKey('smscisco').'&command=sms_view&from='.$eqLogic->getConfiguration('ip', '127.0.0.1').'"', PHP_EOL;
    echo 'set cmd "cellular '.$eqLogic->getConfiguration('cell_interface', '0').' lte sms view all"', PHP_EOL; 
    echo 'set output [exec $cmd]', PHP_EOL;
    echo 'set token [http::geturl $url -type "text/plain" -query $output]', PHP_EOL;
    echo 'set response [http::data $token]', PHP_EOL;
    echo 'http::cleanup $token', PHP_EOL;
    echo 'puts -nonewline "show (...) radio - HTTP response: $response."', PHP_EOL;
    die();
  }
  
  if ($command == "get_ciscoconfig") {
    /*
      event manager applet jeedom_sms2 authorization bypass
      event syslog pattern "New SMS received"
      action 010 cli command "enable"
      action 020 cli command "term len 0"
      action 030 cli command "tclsh flash:/tcl/SendCommandHTTP2.tcl"
      action 040 syslog msg "$_cli_result"
      action 050 cli command "cellular 0/1/0 lte sms delete all" pattern "confirm"
      action 060 cli command "y"
      action 070 puts "SMS inbox cleared"
      
      event manager applet jeedom_sms1 authorization bypass
      event timer watchdog time 900
      action 010 cli command "enable"
      action 020 cli command "tclsh flash:/tcl/SendCommandHTTP1.tcl"
      action 030 syslog msg "$_cli_result"  
    */
    echo 'event manager applet jeedom_sms2 authorization bypass', PHP_EOL;
    echo 'event syslog pattern "New SMS received" maxrun 120', PHP_EOL;
    echo 'action 010 cli command "enable"', PHP_EOL;
    echo 'action 020 cli command "term len 0"', PHP_EOL;
    echo 'action 030 cli command "tclsh flash:/tcl/SendCommandHTTP2.tcl"', PHP_EOL;
    echo 'action 040 syslog msg "$_cli_result"', PHP_EOL;
    echo 'action 050 cli command "cellular 0/1/0 lte sms delete all" pattern "confirm"', PHP_EOL;
    echo 'action 060 cli command "y"', PHP_EOL;
    echo 'action 070 puts "SMS inbox cleared"', PHP_EOL;
    echo PHP_EOL;
    echo 'event manager applet jeedom_sms1 authorization bypass', PHP_EOL;
    echo 'event timer watchdog time 900', PHP_EOL;
    echo 'action 010 cli command "enable"', PHP_EOL;
    echo 'action 020 cli command "tclsh flash:/tcl/SendCommandHTTP1.tcl"', PHP_EOL;
    echo 'action 030 syslog msg "$_cli_result"', PHP_EOL;
    echo 'source "tmpsys:lib/tcl/http.tcl"', PHP_EOL;
    die();
  }  
  
  /* 
    Commands to send SMS
    cellular 0/1/0 lte sms send +33621783556 test
  */  
  
  $result = file_get_contents("php://input");
  
  if ($command == 'show_radio') {
    $data = parseCiscoCellularRadioOutput($result); 
    foreach ($data as $key => $field) {
      if ($field['value'] != null && !is_array($field['value'])) { 
        $cmd = $theEqLogic->getCmd(null, 'radio_' . $key);
        if (is_object($cmd)) {
          log::add('smscisco', 'debug', "found cmd for logical id = 'radio_$key': ".$field['value']);
          $cmd->event($field['value']);
        }
      }
    }
    $signal = computeRadioScore($data);
    $cmd = $theEqLogic->getCmd(null, 'radio_signal');
    if (is_object($cmd)) {
      log::add('smscisco', 'debug', "found cmd for logical id = 'radio_signal': ".$signal);
      $cmd->event($signal);
    }
    echo "OK";
    die();
  }
  
  if ($command == 'show_network') {
    $data = parseCiscoCellularNetworkOutput($result); 
    foreach ($data as $key => $field) {
      if ($field['value'] != null && !is_array($field['value'])) { 
        $cmd = $theEqLogic->getCmd(null, 'network_' . $key);
        if (is_object($cmd)) {
          log::add('smscisco', 'debug', "found cmd for logical id = 'network_$key': ".$field['value']);
          $cmd->event($field['value']);
        }
      }
    }
    echo "OK";
    die();
  }  
  
  
  if ($command == 'sms_view') {
    $data = parseCiscoSMSView($result);
    foreach ($data as $sms) {
      $reply = '';
		  $smsOk = false;
      foreach ($theEqLogic->getCmd() as $cmd) {
        if (strpos($cmd->getConfiguration('phonenumber'), $sms['FROM']) === false) {
          continue;
        }
        $smsOk = true;
        log::add('smscisco', 'info', 'SMS from '.$sms['FROM'].': '. $sms['BODY']);
        if ($cmd->askResponse($sms['BODY'])) {
          log::add('smscisco', 'debug', 'This message is an asnwer to a previous reply');
          continue;
        }
        handleMessage($cmd, $sms['FROM'], $sms['BODY']);
        break;
      }
      if (!$smsOk) {  // phone number has not been found
        if ($theEqLogic->getConfiguration('allowUnknownOrigin', 0) == 1) {
          if ($theEqLogic->getConfiguration('autoAddNewNumber', 0) == 1) {
            log::add('smscisco', 'info', 'SMS from unknon phone number, autocreation: '.secureXSS($sms['FROM']).' - '. secureXSS($sms['BODY']));
            $new_number = new smsCmd();
            $new_number->setType('action');
            $new_number->setSubType('message');
            $new_number->setEqLogic_id($theEqLogic->getId());
            $new_number->setName('PN '.$sms['FROM']);
            $new_number->setConfiguration('phonenumber', $sms['FROM']);
            $new_number->save();
            
            handleMessage($new_number, $sms['FROM'], $sms['BODY']);
            } else {
            log::add('smscisco', 'info', 'SMS from unknown phone number and this is allowed: '.secureXSS($sms['FROM']).' - ' . secureXSS($sms['BODY']));
            $eqLogic->checkAndUpdateCmd('sms', $sms['BODY']);
            $eqLogic->checkAndUpdateCmd('sender', $sms['FROM']);
          }
          $smsOk = true;
        }
      }   
		  if (!$smsOk) {
        log::add('smscisco', 'info', 'SMS from unknown (and not allowed) phone number: '. secureXSS($sms['FROM']).' - '.secureXSS($sms['BODY']));
      }
    }
    echo "OK";
    die();
  }
  /*
    
    $eqLogics = eqLogic::byType('smscisco', true);
    if (count($eqLogics) < 1) {
    log::add('smscisco', 'debug', __("Aucun équipement SMS activé", __FILE__));
    die();
    }
    if (isset($result['devices'])) {
    foreach ($result['devices'] as $key => $datas) {
    $message = trim($datas['message']);
    $number = $datas['number'];
    if (strlen($number) < 10) {
    continue;
    }
    if ($message == '' || $number == '') {
    continue;
    }
    if ($number == 'none') {
    message::add('smscisco', 'Error : ' . $message, '', 'smscmderror');
    continue;
    }
    if (strlen($number) == 11) {
    $number = '+' . $number;
    }
    $formatedPhoneNumber = '0' . substr($number, 3);
    $reply = '';
    $smsOk = false;
    foreach ($eqLogics as $eqLogic) {
    foreach ($eqLogic->getCmd() as $cmd) {
    if (strpos($cmd->getConfiguration('phonenumber'), $number) === false && strpos($cmd->getConfiguration('phonenumber'), $formatedPhoneNumber) === false) {
    continue;
    }
    $smsOk = true;
    log::add('smscisco', 'info', __('Message venant de ', __FILE__) . $formatedPhoneNumber . ' : ' . $message);
    if ($cmd->askResponse($message)) {
    continue (3);
    }
    handleMessage($cmd, $number, $message);
    break;
    }
    if (!$smsOk) {
    if ($eqLogic->getConfiguration('allowUnknownOrigin', 0) == 1) {
    if ($eqLogic->getConfiguration('autoAddNewNumber', 0) == 1) {
    log::add('smscisco', 'info', __('Message venant d\'un numéro inconnu, création auto activée:', __FILE__) . secureXSS($number) . ' (' . secureXSS($formatedPhoneNumber) . ') : ' . secureXSS($message));
    $new_number = new smsCmd();
    $new_number->setType('action');
    $new_number->setSubType('message');
    $new_number->setEqLogic_id($eqLogic->getId());
    $new_number->setName($number);
    $new_number->setConfiguration('phonenumber', $number);
    $new_number->save();
    
    handleMessage($new_number, $number, $message);
    } else {
    log::add('smscisco', 'info', __('Message venant d\'un numéro inconnu mais les numéros inconnus sont autorisés : ', __FILE__) . secureXSS($number) . ' (' . secureXSS($formatedPhoneNumber) . ') : ' . secureXSS($message));
    $eqLogic->checkAndUpdateCmd('sms', $message);
    $eqLogic->checkAndUpdateCmd('sender', $number);
    }
    $smsOk = true;
    }
    }
    }
    
    if (!$smsOk) {
    log::add('smscisco', 'info', __('Message venant d\'un numéro non autorisé : ', __FILE__) . secureXSS($number) . ' (' . secureXSS($formatedPhoneNumber) . ') : ' . secureXSS($message));
    }
    }
    }
    
  */
 echo "NOK";
 die();