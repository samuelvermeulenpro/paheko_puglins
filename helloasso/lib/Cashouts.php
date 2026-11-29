<?php

namespace Paheko\Plugin\HelloAsso;

use Paheko\Plugin\HelloAsso\Entities\Order;
use Paheko\Plugin\HelloAsso\API;

use Paheko\DB;

use KD2\DB\EntityManager as EM;
use Paheko\DynamicList;
use Paheko\Plugin\HelloAsso\Entities\Cashout;

class Cashouts
{
	static public function get(int $id): ?Cashout
	{
		return EM::findOneById(Cashout::class, $id);
	}

	static public function list(): DynamicList
	{
		$columns = [
			'org_name' => [
				'label' => 'Organisme',
				'select' => 'c.org_name',
			],
			'id' => [
				'label' => 'Numéro',
				'select' => 'c.id',
			],
			'creation_date' => [
				'label' => 'Date du versement',
				'select' => 'c.creation_date',
			],
			'start_date' => [
				'label' => 'Début période',
				'select' => 'c.start_date',
			],
			'end_date' => [
				'label' => 'Fin période',
				'select' => 'c.end_date',
			],
			'amount' => [
				'label' => 'Montant',
				'select' => 'c.amount',
			],
			'id_transaction' => [
				'label' => 'Écriture',
				'select' => 'c.id_transaction',
			],
		];

		$tables = sprintf('%s AS c', Cashout::TABLE);
		$list = new DynamicList($columns, $tables);
		$list->orderBy('creation_date', true);

		return $list;
	}

	/**
	 * Synchronizes remote list of cashout with local DB
	 * @return void
	 */
	static public function sync(string $org_slug): void
	{
		$params = [
			'sortOrder'   => 'desc',
		];

		$i = API::getInstance()->syncWithPagination('listCashouts', $org_slug, $params);

		$db = DB::getInstance();
		$db->begin();

		foreach ($i as $item) {
			self::syncCashout($item);
		}

		$db->commit();
	}

	private static function syncCashout(\stdClass $data): void
	{
		if (self::exists($data->id)) {
			return;
		}

		$entity = new Cashout;

		$entity->set('raw_data', json_encode($data));

		$data = self::transform($data);

		$entity->import([
			'id'            => $data->id,
			'org_slug'      => $data->org_slug,
			'start_date'    => $data->start_date,
			'end_date'      => $data->end_date,
			'creation_date' => $data->creation_date,
			'amount'        => $data->totalAmount,
		]);

		$entity->save();
	}

	static protected function transform(\stdClass $data): \stdClass
	{
		$data->id = (int) $data->id;
		$data->start_date = new \DateTime($data->startDate);
		$data->end_date = new \DateTime($data->endDate);
		$data->creation_date = new \DateTime($data->creationDate);

		$data->org_slug = $data->organizationSlug;
		$data->org_name = $data->organizationName;

		return $data;
	}
}
