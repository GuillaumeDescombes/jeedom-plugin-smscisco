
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
 
$("#table_cmd").sortable({axis: "y", cursor: "move", items: ".cmd", placeholder: "ui-state-highlight", tolerance: "intersect", forcePlaceholderSize: true});


/*
 * Fonction pour l'ajout de commande, appellé automatiquement par plugin.template
 */
 function addCmdToTable(_cmd) {
    if (!isset(_cmd)) {
        var _cmd = {configuration: {}};
    }
    if (!isset(_cmd.configuration)) {
        _cmd.configuration = {};
    }

    if (!isset(_cmd.type) || !isset(_cmd.subType)) {
      // user is adding a new action message command
      _cmd.type = 'action';
      _cmd.subType = 'message';
    }

    //console.log(_cmd);    
    var tr = '<tr class="cmd" data-cmd_id="' + init(_cmd.id) + '">';
    
    tr += '<td class="hidden-xs">';
    tr += '<span class="cmdAttr" data-l1key="id"></span>';
    tr += '</td>';
    tr += '<td>';    
    tr += '<div class="input-group">';
    tr += '<input class="cmdAttr form-control input-sm roundedLeft" data-l1key="name" placeholder="Name">';  
    tr += '<span class="input-group-btn">';
    tr += '<a class="cmdAction btn btn-sm btn-default" data-l1key="chooseIcon" title="Choose Icon"><i class="fas fa-icons"></i></a>';
    tr += '</span>';
    tr += '<span class="cmdAttr input-group-addon roundedRight" data-l1key="display" data-l2key="icon" style="font-size:19px;padding:0 5px 0 0!important;"></span>';
    tr += '</div>';    
//tr += '<select class="cmdAttr form-control input-sm" data-l1key="value" style="display : none;margin-top : 5px;" title="La valeur de la commande vaut par défaut la commande">';
//tr += '<option value="">Aucune</option>';
//tr += '</select>';
    tr += '</td>';

    tr += '<td>';
    tr += '<span class="type" type="' + init(_cmd.type) + '" style="">' + jeedom.cmd.availableType() + '</span>';
    tr += '<span class="subType" subType="' + init(_cmd.subType) + '" style=""></span>';
    tr += '</td>';
    
    tr += '<td>';
    tr += '<input class="cmdAttr form-control input-sm" data-l1key="logicalId">';
    tr += '</td>';    
    
    tr += '<td>';
    tr += '<select class="form-control cmdAttr input-sm" data-l1key="configuration" data-l2key="user" style="display:none;"></select>';
    tr += '</td>';
    
    tr += '<td>';
    tr += '<input class="cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="phonenumber" style="display:none;">';      
    tr += '</td>';

    tr += '<td>'
    tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isVisible" checked/>Show</label> '
    tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isHistorized" checked/>History</label> '
    tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="display" data-l2key="invertBinary"/>Inverse</label> '
    tr += '<div style="margin-top:7px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="minValue" placeholder="Min" title="Min" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="maxValue" placeholder="Max" title="Max" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="unite" placeholder="Unité" title="Unit" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="listValue" placeholder="{{Liste de valeur|texte séparé par ;}}" title="Liste" style="margin-top : 5px;">';
    tr += '</div>'
    tr += '</td>'
    
    tr += '<td>';
    tr += '<span class="cmdAttr" data-l1key="htmlstate"></span>'; 
    tr += '</td>';    

    tr += '<td>';
    if (is_numeric(_cmd.id)) {
        tr += '<a class="btn btn-default btn-xs cmdAction" data-action="configure"><i class="fas fa-cogs"></i></a> ';
        tr += '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fa fa-rss"></i> Test</a>';
    }
    tr += '<i class="fa fa-minus-circle pull-right cmdAction cursor" data-action="remove"></i>';
    tr += '</td>';
    
    tr += '</tr>';
    $('#table_cmd tbody').append(tr);
    $('#table_cmd tbody tr').last().setValues(_cmd, '.cmdAttr');
    if (isset(_cmd.type)) {
      $('#table_cmd tbody tr:last .cmdAttr[data-l1key=type]').value(init(_cmd.type));
    }
    jeedom.cmd.changeType($('#table_cmd tbody tr').last(), init(_cmd.subType));
    var tr = $('#table_cmd tbody tr:last');
    jeedom.eqLogic.buildSelectCmd({
      id:  $('.eqLogicAttr[data-l1key=id]').value(),
      filter: {type: 'info'},
      error: function (error) {
        $('#div_alert').showAlert({message: error.message, level: 'danger'});
      },
      success: function (result) {
        tr.find('.cmdAttr[data-l1key=value]').append(result);
        tr.setValues(_cmd, '.cmdAttr');
        jeedom.cmd.changeType(tr, init(_cmd.subType));
        initTooltips();
      }
    });
    
    var tr = $('#table_cmd tbody tr:last');
    jeedom.user.all({
      error: function (error) {
        $('#div_alert').showAlert({ message: error.message, level: 'danger' });
      },
      success: function (data) {
        var option = '<option value="">None</option>';
        for (var i in data) {
          option += '<option value="' + data[i].id + '">' + data[i].login + '</option>';
        }
        tr.find('.cmdAttr[data-l1key=configuration][data-l2key=user]').empty().append(option);
        tr.setValues(_cmd, '.cmdAttr');
        modifyWithoutSave = false;
      }
    });
    
    var tr = $('#table_cmd tbody tr:last');
    tr.find('.subType').on('change', function () {
        var valType = tr.find('.cmdAttr[data-l1key=type]').val();
        var valSubType = tr.find('.cmdAttr[data-l1key=subType]').val();
        var valogicalId = tr.find('.cmdAttr[data-l1key=logicalId]').val();
        //console.log("Change subType: " + valType + "|" + valSubType);
        tr.find('.cmdAttr[data-l1key=configuration][data-l2key=user]').toggle(valType=="action" && valSubType=="message" && valogicalId!="send_to_custom_number");
        tr.find('.cmdAttr[data-l1key=configuration][data-l2key=phonenumber]').toggle(valType=="action" && valSubType=="message" && valogicalId!="send_to_custom_number");
    }).change();       
    tr.find('.type').on('change', function () {
        var valType = tr.find('.cmdAttr[data-l1key=type]').val();
        var valSubType = tr.find('.cmdAttr[data-l1key=subType]').val();
        var valogicalId = tr.find('.cmdAttr[data-l1key=logicalId]').val();
        //console.log("Change Type: " + valType + "|" + valSubType);
        tr.find('.cmdAttr[data-l1key=configuration][data-l2key=user]').toggle(valType=="action" && valSubType=="message" && valogicalId!="send_to_custom_number");
        tr.find('.cmdAttr[data-l1key=configuration][data-l2key=phonenumber]').toggle(valType=="action" && valSubType=="message" && valogicalId!="send_to_custom_number");
    }).change();

    tr.find('.cmdAttr[data-l1key=configuration][data-l2key=phonenumber]').on('change', function () {
      var valPN = tr.find('.cmdAttr[data-l2key=phonenumber]').val();
      if (valPN=="") return;
      //console.log("Change PN: " + valPN);
      var vallogicalId = valPN.replace(/[^\w\s]/gi, '').replace(/ /g,"");
      tr.find('.cmdAttr[data-l1key=logicalId]').val("send_to_" + vallogicalId);
    }).change();

}

$('.eqLogicAttr[data-l2key="allowUnknownOrigin"]').on('change', function () {
  $('#autoAddNewNumber').toggle(this.checked);
}).change();

$('.eqLogicAttr[data-l2key="autoAddNewNumber"]').on('change', function () {
  $('#autoAddNewNumberWarning').toggle(this.checked);
}).change();
