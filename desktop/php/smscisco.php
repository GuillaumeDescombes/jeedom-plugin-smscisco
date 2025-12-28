<?php
if (!isConnect('admin')) {
  throw new Exception('{{401 - Accès non autorisé}}');
}
$plugin = plugin::byId('smscisco');
sendVarToJS('eqType', $plugin->getId());
$eqLogics = eqLogic::byType($plugin->getId());
?>

<div class="row row-overflow">
	<div class="col-xs-12 eqLogicThumbnailDisplay">
		<legend><i class="fas fa-cog"></i> Management</legend>
		<div class="eqLogicThumbnailContainer">
			<div class="cursor eqLogicAction logoPrimary" data-action="add">
				<i class="fas fa-plus-circle"></i>
				<br />
				<span>Ajouter</span>
			</div>
			<div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
				<i class="fas fa-wrench"></i>
				<br />
				<span>Configuration</span>
			</div>
		</div>
		<legend><i class="fas fa-sms"></i>My SMS CISCO Gateways</legend>
		<input class="form-control" placeholder="{{Rechercher}}" id="in_searchEqlogic" />
		<div class="eqLogicThumbnailContainer">
			<?php
        foreach ($eqLogics as $eqLogic) {
          $opacity = ($eqLogic->getIsEnable()) ? '' : 'disableCard';
          echo '<div class="eqLogicDisplayCard cursor ' . $opacity . '" data-eqLogic_id="' . $eqLogic->getId() . '">';
          echo '<img src="' . $plugin->getPathImgIcon() . '" />';
          echo '<br>';
          echo '<span class="name">' . $eqLogic->getHumanName(true, true) . '</span>';
          echo '</div>';
        }
      ?>
    </div>
	</div>

	<div class="col-xs-12 eqLogic" style="display: none;">
		<div class="input-group pull-right" style="display:inline-flex">
			<span class="input-group-btn">
				<a class="btn btn-sm btn-default eqLogicAction roundedLeft" data-action="configure"><i class="fas fa-cogs"></i><span class="hidden-xs"> Advanced Configuration</span>
				</a><a class="btn btn-sm btn-default eqLogicAction" data-action="copy"><i class="fas fa-copy"></i><span class="hidden-xs"> Duplicate</span>
				</a><a class="btn btn-sm btn-success eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> Save
				</a><a class="btn btn-sm btn-danger eqLogicAction roundedRight" data-action="remove"><i class="fas fa-minus-circle"></i> Delete
				</a>
			</span>
		</div>
		<ul class="nav nav-tabs" role="tablist">
			<li role="presentation"><a class="eqLogicAction cursor" aria-controls="home" role="tab" data-action="returnToThumbnailDisplay"><i class="fas fa-arrow-circle-left"></i></a></li>
			<li role="presentation" class="active"><a href="#eqlogictab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-tachometer-alt"></i> Equipment</a></li>
			<li role="presentation"><a href="#commandtab" aria-controls="profile" role="tab" data-toggle="tab"><i class="fas fa-list"></i> Commands</a></li>
		</ul>
		<div class="tab-content" style="height:calc(100% - 50px);overflow:auto;overflow-x: hidden;">
			<div role="tabpanel" class="tab-pane active" id="eqlogictab">
				<form class="form-horizontal">
					<fieldset>
						<div class="col-lg-7">
							<legend><i class="fas fa-wrench"></i> Global settings</legend>
							<div class="form-group">
								<label class="col-sm-4 control-label">Name of the Gateway</label>
								<div class="col-sm-6">
									<input type="text" class="eqLogicAttr form-control" data-l1key="id" style="display:none;">
									<input type="text" class="eqLogicAttr form-control" data-l1key="name" placeholder="Name of the Gateway">
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">Parent Objet</label>
								<div class="col-sm-6">
									<select id="sel_object" class="eqLogicAttr form-control" data-l1key="object_id">
										<option value="">None</option>
										<?php
										$options = '';
										foreach ((jeeObject::buildTree(null, false)) as $object) {
											$options .= '<option value="' . $object->getId() . '">' . str_repeat('&nbsp;&nbsp;', $object->getConfiguration('parentNumber')) . $object->getName() . '</option>';
										}
										echo $options;
										?>
									</select>
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">Category</label>
								<div class="col-sm-8">
									<?php
									foreach (jeedom::getConfiguration('eqLogic:category') as $key => $value) {
										echo '<label class="checkbox-inline">';
										echo '<input type="checkbox" class="eqLogicAttr" data-l1key="category" data-l2key="' . $key . '" >' . $value['name'];
										echo '</label>';
									}
									?>
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">Options</label>
								<div class="col-sm-6">
									<label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked>{{Activer}}</label>
									<label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked>{{Visible}}</label>
								</div>
							</div>

							<legend><i class="fas fa-cogs"></i>Specific Settings</legend>
<div class="form-group">
  <label class="col-sm-4 control-label">IP of the Cisco gateway</label>
  <div class="col-sm-6">
    <input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="ip" placeholder="127.0.0.1">
  </div>
</div>
<div class="form-group">
  <label class="col-sm-4 control-label">Login</label>
  <div class="col-sm-6">
    <input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="login" placeholder="sms">
  </div>
</div>
<div class="form-group">
  <label class="col-sm-4 control-label">Password</label>
  <div class="col-sm-6">
    <input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="password" placeholder="sms!!">
  </div>
</div>

							<div class="form-group">
								<label class="col-sm-4 control-label">Type of Cellular Interface</label>
								<div class="col-sm-6">
									<select id="sel_object" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="type_cell_interface">
										<option value="lte" selected>LTE</option>
										<option value="cdma">CDMA</option>
										<option value="gsm">GSM/GPRS</option>
									</select>
								</div>
							</div>

<div class="form-group">
  <label class="col-sm-4 control-label">Celular interface</label>
  <div class="col-sm-6">
    <input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="cell_interface" placeholder="0/1/0">
  </div>
</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">Disable interactions</label>
								<div class="col-sm-6">
									<input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="disableInteract" />
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label help" data-help="Allow SMS from unknown phone number. Note: interactions will be disabled for those phone numbers">Allow SMS from unknown phone numbers</label>
								<div class="col-sm-6">
									<input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="allowUnknownOrigin" />
								</div>
							</div>
							<div class="form-group" id="autoAddNewNumber" style="display: none;">
								<label class="col-sm-4 control-label help" data-help="Add unknown phone number in command list">Add unknown phone numbers in command list</label>
								<div class="col-sm-6">
									<input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="autoAddNewNumber" />
								</div>
								<div id="autoAddNewNumberWarning">
									<div class="col-sm-12">
										<div class="alert alert-warning globalRemark">
											Please enable this option only if you know what yu are doing !!!
										</div>
									</div>
								</div>
							</div>
						</div>
					</fieldset>
				</form>
			</div>
			<div role="tabpanel" class="tab-pane" id="commandtab">
				<a class="btn btn-success btn-sm cmdAction pull-right" data-action="add" style="margin-top:5px;"><i class="fas fa-plus-circle"></i> Add a Phone Number</a><br /><br />
				<table id="table_cmd" class="table table-bordered table-condensed">
					<thead>
						<tr>
              <th class="hidden-xs" style="width:50px;">ID</th>
							<th style="width:200px;">Name</th>
              <th style="width:130px;">Type</th>              
              <th style="width:150px;">Logical Id</th>
							<th style="width:100px;">User</th>
							<th style="width:120px;">Phone Number</th>
							<th style="width:200px">Options</th>
							<th style="width:100px;">State</th>
							<th style="width:150px;">Actions</th>
						</tr>
					</thead>
					<tbody>

					</tbody>
				</table>
			</div>
		</div>

	</div>
</div>

<?php include_file('desktop', 'smscisco', 'js', 'smscisco'); ?>
<?php include_file('core', 'plugin.template', 'js'); ?>
