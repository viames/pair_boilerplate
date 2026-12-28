<?php

use Pair\Helpers\Translator;
use Pair\Html\Escape;

?>
<main class="entry-body">
	<h1><?php print Escape::html(Translator::do('WELCOME_NAME', $state->name)); ?></h1>
	<p><?php print Escape::html(Translator::do('APP_RUNNING', [$state->application, $state->version])); ?></p>
	<div class="entry-actions">
		<?php if ($state->development) { ?>
			<section>
				<h2><?php print Translator::do('FIRST_MODULE'); ?></h2>
				<div class="entry-copy">
					<code id="command">vendor/bin/pair make:module orders</code>
					<button type="button" class="entry-tool" data-copy="command" data-done="<?php print Translator::do('COPIED_COMMAND'); ?>" data-failed="<?php print Translator::do('COPY_MANUALLY'); ?>" aria-live="polite" hidden><?php print Translator::do('COPY_COMMAND'); ?></button>
				</div>
			</section>
		<?php } ?>
		<nav class="entry-shortcuts">
			<a href="user/profileEdit"><?php print Translator::do('EDIT_CREDENTIALS'); ?> <span aria-hidden="true">→</span></a>
			<a href="selftest"><?php print Translator::do('VERIFY_INSTALLATION'); ?> <span aria-hidden="true">→</span></a>
			<?php if ($state->development) { ?>
				<a href="crafter"><?php print Translator::do('OPEN_CRAFTER'); ?> <span aria-hidden="true">→</span></a>
			<?php } ?>
		</nav>
		<a class="entry-primary" href="users"><?php print Translator::do('MANAGE_USERS'); ?> <span aria-hidden="true">→</span></a>
		<a class="entry-exit" href="user/logout"><?php print Translator::do('LOGOUT'); ?></a>
	</div>
</main>
