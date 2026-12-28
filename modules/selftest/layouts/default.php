<div class="row">
	<div class="col-lg-12">
		<div class="card">
			<div class="card-header text-end">
				<a class="btn btn-primary btn-sm" href="selftest/default"><i class="fa fa-redo" aria-hidden="true"></i> <?php BoilerplateLayout::printText('REFRESH'); ?></a>
			</div>
			<div class="card-body">
				<div class="table-responsive">
					<table class="table table-hover">
						<tbody><?php
		
						foreach ($state->sections as $name=>$tests) {

							?><tr><th colspan="2"><?php print $name ?></th></tr><?php

							foreach ($tests as $item) {
						
								?><tr>
									<td><?php print $item->label ?></td>
									<td><?php print $item->result ? PAIR_CHECK_ICON : PAIR_TIMES_ICON ?></td>
								</tr><?php
								
							}
		
						}
	
						?></tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>
