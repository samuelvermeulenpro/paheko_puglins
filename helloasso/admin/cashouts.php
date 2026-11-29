<?php

namespace Paheko;

use Paheko\Plugin\HelloAsso\Cashouts;
use Paheko\Users\Session;

require __DIR__ . '/_inc.php';

$list = Cashouts::list();
$list->loadFromQueryString();

$id_creator = Session::getUserId();
$csrf_key = 'cashout_sync';

$form->runIf('create_transaction', function () use ($id_creator) {
	$id = $_POST['create_transaction'];
	$cashout = Cashouts::get($id);
	$cashout->importTransaction($id_creator);
}, $csrf_key, './cashouts.php');

$tpl->assign(compact('list', 'csrf_key'));

$tpl->display(PLUGIN_ROOT . '/templates/cashouts.tpl');
