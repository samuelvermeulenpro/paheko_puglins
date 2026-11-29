<?php

namespace Paheko;

use Paheko\Plugin\HelloAsso\Cashouts;
use Paheko\Plugin\HelloAsso\HelloAsso;

$db = DB::getInstance();

$old_version = $plugin->oldVersion();

if (version_compare($old_version, '0.3.3', '<')) {
	$db->import(__DIR__ . '/uninstall.sql');
	$db->import(__DIR__ . '/schema.sql');
	$plugin->setConfig('last_sync', null);
}

if (version_compare($old_version, '1.0.1', '<')) {
	$db->exec('DROP INDEX plugin_helloasso_forms_key;');
	$db->exec('CREATE UNIQUE INDEX IF NOT EXISTS plugin_helloasso_forms_key ON plugin_helloasso_forms(org_slug, type, slug);');
}

if (version_compare($old_version, '1.0.2', '<')) {
	$db->exec('CREATE TABLE IF NOT EXISTS plugin_helloasso_payments_items (
		id_payment INTEGER NOT NULL REFERENCES plugin_helloasso_payments(id) ON DELETE CASCADE,
		id_item INTEGER NOT NULL REFERENCES plugin_helloasso_items(id) ON DELETE CASCADE,
		share_amount INTEGER NULL
	);

	CREATE UNIQUE INDEX IF NOT EXISTS plugin_helloasso_payments_items_unique ON plugin_helloasso_payments_items (id_payment, id_item);');

	$sql = 'SELECT id, raw_data FROM plugin_helloasso_payments;';

	foreach ($db->iterate($sql) as $payment) {
		$data = json_decode($payment->raw_data);

		foreach ($data->items as $item) {
			$db->preparedQuery('REPLACE INTO plugin_helloasso_payments_items (id_payment, id_item, share_amount) VALUES (?, ?, ?);', $payment->id, $item->id, $item->shareAmount);
		}
	}
}

if (version_compare($old_version, '1.0.3', '<')) {
	$db->exec('ALTER TABLE plugin_helloasso_forms_options ADD COLUMN id_project INTEGER NULL REFERENCES acc_projects(id) ON DELETE SET NULL');
	$db->exec('ALTER TABLE plugin_helloasso_forms_tiers ADD COLUMN id_project INTEGER NULL REFERENCES acc_projects(id) ON DELETE SET NULL');
	$db->exec('ALTER TABLE plugin_helloasso_forms ADD COLUMN id_project INTEGER NULL REFERENCES acc_projects(id) ON DELETE SET NULL');
}

if (version_compare($old_version, '1.1.0', '<')) {
	$db->exec('ALTER TABLE plugin_helloasso_payments ADD COLUMN method TEXT NOT NULL DEFAULT \'Carte\';');
}

if (version_compare($old_version, '1.2.0', '<')) {
	$db->exec('CREATE TABLE IF NOT EXISTS plugin_helloasso_cashouts (
		id INTEGER PRIMARY KEY NOT NULL,

		org_name TEXT NOT NULL,
		org_slug TEXT NOT NULL,

		start_date TEXT NOT NULL,
		end_date TEXT NOT NULL,
		creation_date TEXT NOT NULL,
		amount INTEGER NOT NULL,

		id_transaction INTEGER NULL REFERENCES acc_transactions(id) ON DELETE SET NULL,

		raw_data TEXT NOT NULL
	);');
}
