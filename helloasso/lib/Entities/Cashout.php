<?php

namespace Paheko\Plugin\HelloAsso\Entities;

use Paheko\Entity;

use KD2\DB\EntityManager as EM;
use Paheko\Accounting\Years;
use Paheko\DB;
use Paheko\Entities\Accounting\Line;
use Paheko\Entities\Accounting\Transaction;
use Paheko\Plugin\HelloAsso\HelloAsso;
use Paheko\UserException;
use Paheko\Utils;

class Cashout extends Entity
{
	const TABLE = 'plugin_helloasso_cashouts';

	protected int $id;
	protected \DateTime $start_date;
	protected \DateTime $end_date;
	protected \DateTime $creation_date;
	protected int $amount;

	protected ?int $id_transaction;

	protected string $org_slug;
	protected string $org_name;

	protected string $raw_data;

	public function importForm(?array $source = null): void
	{
		$source ??= $_POST;

		if (isset($source['payment_account_code']) && is_array($source['payment_account_code'])) {
			$source['payment_account_code'] = key($source['payment_account_code']);
		}

		parent::importForm($source);
	}

	public function importTransaction(?int $id_creator)
	{
		$ha = HelloAsso::getInstance();
		$report = [];

		$db = DB::getInstance();
		$db->begin();

		if (!$this->id_transaction) {
			$transaction = $this->createTransaction($ha, $id_creator);
			$transaction->save();

			$this->set('id_transaction', $transaction->id());
			$report[] = ['status' => 'created', 'message' => 'Écriture comptable créée'];
			$this->save();
		}

		$db->commit();

		return $report;
	}

	public function createTransaction(HelloAsso $ha, ?int $id_creator = null): ?Transaction
	{
		$config = $ha->getConfig();

		$ref = 'HELLOASSO-V' . $this->id;

		// Stop here if transaction already exists
		$found = EM::findOne(Transaction::class, 'SELECT * FROM @TABLE WHERE reference = ? LIMIT 1;', $ref);

		if ($found) {
			return $found;
		}

		if (!($config->bank_account_code ?? false)) {
			throw new UserException('Aucun compte n\'est sélectionné pour les versements, dans la configuration de l\'extension.');
		}

		if ($this->id_transaction) {
			throw new UserException('Cette commande a déjà une écriture liée');
		}

		$year = Years::get(Years::getMatchingOpenYearId($this->creation_date));

		if (!$year) {
			throw new UserException('Aucun exercice comptable ouvert à la date du versement');
		}

		$accounts = $year->accounts();

		$get_account = function (string $code) use ($accounts, $year): int {
			static $list = [];
			$list[$code] ??= $accounts->getIdFromCode($code);

			if (!$list[$code]) {
				throw new UserException(sprintf('Le compte "%s" n\'existe pas dans le plan comptable "%s"', $code, $year->chart()->label));
			}

			return $list[$code];
		};

		$transaction = new Transaction;
		$transaction->type = Transaction::TYPE_TRANSFER;
		$transaction->id_creator = $id_creator;
		$transaction->id_year = $year->id;

		$transaction->date = $this->creation_date;
		$transaction->label = 'Versement HelloAsso n°' . $this->id();
		$transaction->reference = $ref;
		$transaction->notes = sprintf('Versement des payements du %s au %s', Utils::shortDate($this->start_date), Utils::shortDate($this->end_date));

		$line = new Line;
		$line->id_account = $get_account($config->provider_account_code);
		$line->credit = $this->amount;
		$transaction->addLine($line);

		$line = new Line;
		$line->id_account = $get_account($config->bank_account_code);
		$line->debit = $this->amount;
		$transaction->addLine($line);

		return $transaction;
	}
}
