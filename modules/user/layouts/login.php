<?php

use Pair\Core\Env;
use Pair\Helpers\Translator;
use Pair\Html\Escape;

?>
<main class="entry-body entry-compact">
	<h1><?php print Escape::html(Env::get('APP_NAME')); ?></h1>
	<p><?php print Translator::do('SIGN_IN_PROMPT'); ?></p>
	<?php if (null !== $state->error) { ?>
		<div class="entry-error" role="alert" tabindex="-1"><?php print Escape::html($state->error); ?></div>
	<?php } ?>
	<form class="entry-form" action="user/login" method="post">
		<?php $state->form->printToken(); ?>
		<?php $state->form->printControl('timezone'); ?>
		<div class="entry-field">
			<?php $state->form->printLabel('username'); ?>
			<?php $state->form->printControl('username'); ?>
		</div>
		<div class="entry-field">
			<?php $state->form->printLabel('password'); ?>
			<div class="entry-password">
				<?php $state->form->printControl('password'); ?>
				<button type="button" class="entry-tool" aria-controls="password" data-reveal data-hide="<?php print Escape::html(Translator::do('HIDE_VALUE')); ?>" hidden><?php print Translator::do('SHOW_VALUE'); ?></button>
			</div>
		</div>
		<button class="entry-primary" type="submit"><?php print Translator::do('USER_LOGIN_BTN_LABEL'); ?> <span aria-hidden="true">→</span></button>
	</form>
</main>
