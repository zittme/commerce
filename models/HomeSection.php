<?php

namespace Zittme\Modules\Commerce\Models;

use Zittme\Modules\Commerce\Controllers\Base;

class HomeSection
{
	public static function category(int $category_srl, int $count = 12, string $mid = ''): array
	{
		if ($category_srl <= 0)
		{
			return [];
		}
		$ids = self::withDescendants($category_srl);
		if (!count($ids))
		{
			return [];
		}
		$rows = self::fetch(['category_srl_list' => implode(',', $ids), 'list_count' => max(1, min(48, $count)) * 2]);
		return self::finish(array_slice($rows, 0, max(1, min(48, $count))), $mid);
	}

	public static function bestReview(int $count = 12, float $min_rating = 4.0, string $mid = ''): array
	{
		$count = max(1, min(48, $count));
		try
		{
			$stmt = \Zittme\Framework\DB::getInstance()->query(
				'SELECT item_srl, COUNT(*) AS review_count, AVG(rating) AS rating_avg FROM commerce_review GROUP BY item_srl HAVING AVG(rating) >= ? ORDER BY rating_avg DESC, review_count DESC LIMIT 200',
				$min_rating
			);
			$order = [];
			foreach ($stmt as $row)
			{
				$order[] = (int)$row->item_srl;
			}
		}
		catch (\Throwable $e)
		{
			return [];
		}
		if (!count($order))
		{
			return [];
		}
		$by_srl = [];
		foreach (self::fetch(['item_srl_list' => implode(',', $order), 'list_count' => 200]) as $it)
		{
			$by_srl[(int)$it->item_srl] = $it;
		}
		$rows = [];
		foreach ($order as $srl)
		{
			if (isset($by_srl[$srl]))
			{
				$rows[] = $by_srl[$srl];
			}
			if (count($rows) >= $count)
			{
				break;
			}
		}
		return self::finish($rows, $mid);
	}

	public static function categoryTitle(int $category_srl): string
	{
		foreach (self::categories() as $c)
		{
			if ((int)$c->category_srl === $category_srl)
			{
				return Lang::text((string)$c->title);
			}
		}
		return '';
	}

	public static function findCategory(string $key): int
	{
		$key = trim($key);
		if ($key === '')
		{
			return 0;
		}
		if (ctype_digit($key))
		{
			return (int)$key;
		}
		$needle = mb_strtolower($key);
		foreach (self::categories() as $c)
		{
			if (mb_strtolower(trim(Lang::text((string)$c->title))) === $needle || mb_strtolower(trim((string)$c->title)) === $needle)
			{
				return (int)$c->category_srl;
			}
		}
		return 0;
	}

	protected static function categories(): array
	{
		static $cache = null;
		if ($cache === null)
		{
			$output = executeQueryArray('commerce.getCategoryList', (object)['is_active' => 'Y']);
			$cache = ($output->toBool() && is_array($output->data)) ? array_values(array_filter($output->data, function($row) { return !empty($row->category_srl); })) : [];
		}
		return $cache;
	}

	protected static function withDescendants(int $srl): array
	{
		$all = self::categories();
		$known = false;
		foreach ($all as $c)
		{
			if ((int)$c->category_srl === $srl) { $known = true; break; }
		}
		if (!$known)
		{
			return [];
		}
		$ids = [$srl];
		$added = true;
		while ($added)
		{
			$added = false;
			foreach ($all as $c)
			{
				if (in_array((int)$c->parent_srl, $ids, true) && !in_array((int)$c->category_srl, $ids, true))
				{
					$ids[] = (int)$c->category_srl;
					$added = true;
				}
			}
		}
		return $ids;
	}

	protected static function fetch(array $args): array
	{
		$args = (object)array_merge([
			'status_list' => 'sale,soldout',
			'sort_index' => 'item_srl',
			'order_type' => 'desc',
		], $args);
		$output = executeQueryArray('commerce.getItemList', $args);
		$rows = ($output->toBool() && is_array($output->data)) ? $output->data : [];
		$now = Base::now();
		return array_values(array_filter($rows, function($it) use ($now) {
			if (empty($it->item_srl)) return false;
			if (!empty($it->sale_start) && $now < $it->sale_start) return false;
			if (!empty($it->sale_end) && $now > $it->sale_end) return false;
			return true;
		}));
	}

	protected static function finish(array $items, string $mid): array
	{
		if (!count($items))
		{
			return [];
		}
		Lang::textAll($items, ['item_name', 'summary']);
		$srls = array_map(function($it) { return (int)$it->item_srl; }, $items);
		try
		{
			$stmt = \Zittme\Framework\DB::getInstance()->query(
				'SELECT item_srl, COUNT(*) AS review_count, AVG(rating) AS rating_avg FROM commerce_review WHERE item_srl IN (' . implode(',', $srls) . ') GROUP BY item_srl'
			);
			$stats = [];
			foreach ($stmt as $row)
			{
				$stats[(int)$row->item_srl] = $row;
			}
			foreach ($items as $it)
			{
				$stat = $stats[(int)$it->item_srl] ?? null;
				$it->review_count = $stat ? (int)$stat->review_count : 0;
				$it->rating_avg = $stat ? round((float)$stat->rating_avg, 1) : 0;
			}
		}
		catch (\Throwable $e)
		{
		}
		Delivery::attach($items);
		Seller::attachNames($items, $mid);
		Brand::attach($items, $mid);
		$show_seller = (Base::config()->show_seller_on_card ?? 'Y') !== 'N';
		foreach ($items as $it)
		{
			$it->card_seller = $show_seller ? (string)($it->seller_name ?? '') : '';
			$it->card_brand = (string)($it->brand_name ?? '') !== '' ? (string)$it->brand_name : $it->card_seller;
		}
		return $items;
	}
}
