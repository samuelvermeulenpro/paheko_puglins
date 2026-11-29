<?php

namespace Paheko;

use Paheko\Plugin\HelloAsso\Cashouts;

require __DIR__ . '/_inc.php';

$cashout = Cashouts::get((int)qg('id'));

if (!$cashout) {
	throw new UserException('Versement inconnu');
}

$csrf_key = 'cashout_' . $cashout->id;

$form->runIf('link', function () use ($cashout) {
	$cashout->set('id_transaction', (int) $_POST['id_transaction']);
	$cashout->save();
}, $csrf_key, './cashouts.php');

$tpl->assign(compact(
	'cashout',
	'csrf_key',
));

$tpl->display(PLUGIN_ROOT . '/templates/cashout_link_transaction.tpl');
