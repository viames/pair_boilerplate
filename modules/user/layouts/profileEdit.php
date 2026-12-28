<?php

use Pair\Helpers\Translator;
use Pair\Html\Escape;

?>
<div class="card">
	<div class="card-body">
		<form action="user/profileChange" method="post" class="form-horizontal">
			<?php $state->form->printToken(); ?>
			<fieldset class="d-grid gap-3" aria-label="<?php print Escape::html(Translator::do('USER_EDIT', $state->fullName)); ?>">
				<div class="row align-items-center">
					<label class="col-form-label col-md-3 col-lg-2" for="name"><?php print Translator::do('NAME'); ?></label>
					<div class="col-md-9 col-lg-10"><?php $state->form->printControl('name'); ?></div>
				</div>
				<div class="row align-items-center">
					<label class="col-form-label col-md-3 col-lg-2" for="surname"><?php print Translator::do('SURNAME'); ?></label>
					<div class="col-md-9 col-lg-10"><?php $state->form->printControl('surname'); ?></div>
				</div>
				<div class="row align-items-center">
					<label class="col-form-label col-md-3 col-lg-2" for="username"><?php print Translator::do('USERNAME'); ?></label>
					<div class="col-md-9 col-lg-10"><?php $state->form->printControl('username'); ?></div>
				</div>
				<div class="row align-items-center">
					<label class="col-form-label col-md-3 col-lg-2" for="password"><?php print Translator::do('PASSWORD'); ?></label>
					<div class="col-md-9 col-lg-10">
						<?php $state->form->printControl('password'); ?>
					</div>
				</div>
				<div class="row align-items-center" hidden data-password-toggle>
					<label class="col-form-label col-md-3 col-lg-2" for="showPassword"><?php print Translator::do('SHOW_PASSWORD'); ?></label>
					<div class="col-md-9 col-lg-10"><?php $state->form->printControl('showPassword'); ?></div>
				</div>
				<div class="row align-items-center">
					<label class="col-form-label col-md-3 col-lg-2" for="email"><?php print Translator::do('EMAIL'); ?></label>
					<div class="col-md-9 col-lg-10"><?php $state->form->printControl('email'); ?></div>
				</div>
				<div class="row align-items-center">
					<label class="col-form-label col-md-3 col-lg-2" for="localeId"><?php print Translator::do('LANGUAGE'); ?></label>
					<div class="col-md-9 col-lg-10"><?php $state->form->printControl('localeId'); ?></div>
				</div>
				<div class="offset-md-3 offset-lg-2 d-flex gap-2">
					<button type="submit" class="btn btn-primary" value="edit" name="action"><i class="fa fa-save"></i> <?php print Translator::do('CHANGE'); ?></button>
					<a href="user/profile" class="btn btn-secondary"><i class="fa fa-times"></i> <?php print Translator::do('CANCEL'); ?></a>
				</div>
			</fieldset>
		</form>
	</div>
</div>
