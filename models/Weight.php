<?php

namespace Zittme\Modules\Commerce\Models;

class Weight
{
	public const MAX_GRAMS = 100000000;

	protected static $ready = null;

	public static function enabled(): bool
	{
		if ((Config::getConfig()->ship_weight ?? 'N') !== 'Y')
		{
			return false;
		}
		if (self::$ready === null)
		{
			try
			{
				$db = \Zittme\Framework\DB::getInstance();
				foreach (['commerce_item', 'commerce_item_option'] as $table)
				{
					$st = $db->query('SELECT weight FROM ' . $table . ' LIMIT 1');
					if (!$st)
					{
						throw new \RuntimeException($table);
					}
					$st->fetchAll();
				}
				self::$ready = true;
			}
			catch (\Throwable $e)
			{
				self::$ready = false;
			}
		}
		return self::$ready;
	}

	public static function toGrams($input): ?int
	{
		$input = str_replace(',', '.', trim((string)$input));
		if ($input === '' || !is_numeric($input))
		{
			return null;
		}
		return max(0, min(self::MAX_GRAMS, (int)round((float)$input * 1000)));
	}

	public static function toInput($grams): string
	{
		if ($grams === null || $grams === '')
		{
			return '';
		}
		$text = number_format(((int)$grams) / 1000, 3, '.', '');
		return rtrim(rtrim($text, '0'), '.');
	}

	public static function saveItem(int $item_srl, $input): void
	{
		if ($item_srl <= 0 || !self::enabled())
		{
			return;
		}
		\Zittme\Framework\DB::getInstance()->query('UPDATE commerce_item SET weight = ? WHERE item_srl = ?', [(int)self::toGrams($input), $item_srl]);
	}

	public static function saveOption(int $option_srl, $input): void
	{
		if ($option_srl <= 0 || !self::enabled())
		{
			return;
		}
		$grams = self::toGrams($input);
		\Zittme\Framework\DB::getInstance()->query('UPDATE commerce_item_option SET weight = ? WHERE option_srl = ?', [$grams === null ? '' : (string)$grams, $option_srl]);
	}

	public static function unitGrams(object $item, ?object $option): int
	{
		if ($option)
		{
			$own = trim((string)($option->weight ?? ''));
			if ($own !== '' && is_numeric($own))
			{
				return max(0, (int)$own);
			}
			if (($option->option_type ?? 'basic') === 'extra')
			{
				return 0;
			}
		}
		return max(0, (int)($item->weight ?? 0));
	}

	public static function entriesGrams(array $entries): int
	{
		$total = 0;
		foreach ($entries as $entry)
		{
			if (!empty($entry->blocked) || !isset($entry->item) || ($entry->item->is_pin ?? 'N') === 'Y')
			{
				continue;
			}
			$total += self::unitGrams($entry->item, $entry->option ?? null) * max(0, (int)($entry->qty ?? 0));
		}
		return min($total, PHP_INT_MAX);
	}

	public static function orderGrams(array $entries): int
	{
		return self::enabled() ? self::entriesGrams($entries) : -1;
	}

	public static function tierFee(array $zone, int $grams): ?int
	{
		$tiers = is_array($zone['wtiers'] ?? null) ? $zone['wtiers'] : [];
		if ($grams < 0 || !count($tiers))
		{
			return null;
		}
		$fee = 0;
		$matched_from = -1;
		foreach ($tiers as $tier)
		{
			$tier = (array)$tier;
			$from = (int)($tier['from'] ?? 0);
			if ($grams >= $from && $from > $matched_from)
			{
				$matched_from = $from;
				$fee = max(0, (int)($tier['fee'] ?? 0));
			}
		}
		return $fee;
	}
}
