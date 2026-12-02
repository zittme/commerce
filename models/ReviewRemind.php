<?php

namespace Zittme\Modules\Commerce\Models;

class ReviewRemind
{
	public const BATCH = 50;

	public static function tick(): void
	{
		$config = Config::getConfig();
		if (($config->review_remind ?? 'N') !== 'Y')
		{
			return;
		}
		$days = max(0, (int)($config->auto_confirm_days ?? 0));
		if ($days <= 0 || \Zittme\Framework\Cache::get('commerce_review_remind_tick'))
		{
			return;
		}
		\Zittme\Framework\Cache::set('commerce_review_remind_tick', true, 600);
		try
		{
			if (!\DB::getInstance()->isColumnExists('commerce_order_seller', 'review_reminded'))
			{
				return;
			}
			self::run($days, (int)($config->review_remind_since ?? 0) ?: time());
		}
		catch (\Throwable $e)
		{
		}
	}

	public static function run(int $days, int $since): int
	{
		$db = \Zittme\Framework\DB::getInstance();
		$cutoff = date('YmdHis', time() - $days * 86400);
		$floor = date('YmdHis', $since - $days * 86400);
		$st = $db->query('SELECT order_seller_srl, order_srl FROM commerce_order_seller WHERE status = ? AND review_reminded = ? AND delivered_date <> ? AND delivered_date <= ? AND delivered_date >= ? ORDER BY order_seller_srl LIMIT ' . self::BATCH,
			['delivered', 'N', '', $cutoff, $floor]);
		$rows = $st ? $st->fetchAll() : [];
		$sent = 0;
		$has_lang = self::hasLang();
		foreach ($rows as $row)
		{
			$mark = $db->query('UPDATE commerce_order_seller SET review_reminded = ? WHERE order_seller_srl = ? AND review_reminded = ?', ['Y', (int)$row->order_seller_srl, 'N']);
			if (!$mark || $mark->rowCount() < 1)
			{
				continue;
			}
			$st = $db->query('SELECT member_srl, order_code, status' . ($has_lang ? ', lang' : '') . ' FROM commerce_order WHERE order_srl = ?', [(int)$row->order_srl]);
			$order = $st ? ($st->fetchAll()[0] ?? null) : null;
			if (!$order || (int)$order->member_srl <= 0 || $order->status !== 'paid')
			{
				continue;
			}
			$target = self::firstUnreviewed((int)$row->order_seller_srl, (int)$row->order_srl, (int)$order->member_srl);
			if ($target <= 0)
			{
				continue;
			}
			$buyer_lang = self::buyerLang((int)$order->member_srl, (string)($order->lang ?? ''));
			Notify::send((int)$order->member_srl, sprintf(self::text($buyer_lang, 'nc_review_remind'),(string)$order->order_code), Notify::itemUrl($target) . '#shpReviews');
			$sent++;
		}
		return $sent;
	}

	protected static $has_lang = null;

	public static function hasLang(): bool
	{
		if (self::$has_lang === null)
		{
			try
			{
				$st = \Zittme\Framework\DB::getInstance()->query('SELECT lang FROM commerce_order LIMIT 1');
				self::$has_lang = (bool)$st;
				if ($st)
				{
					$st->fetchAll();
				}
			}
			catch (\Throwable $e)
			{
				self::$has_lang = false;
			}
		}
		return self::$has_lang;
	}

	public static function recordLang(int $order_srl): void
	{
		try
		{
			if ($order_srl > 0 && self::hasLang())
			{
				\Zittme\Framework\DB::getInstance()->query('UPDATE commerce_order SET lang = ? WHERE order_srl = ?', [substr((string)\Context::getLangType(), 0, 10), $order_srl]);
			}
		}
		catch (\Throwable $e)
		{
		}
	}

	public static function buyerLang(int $member_srl, string $order_lang): string
	{
		$supported = \Zittme\Framework\Lang::getSupportedList();
		if ($order_lang !== '' && isset($supported[$order_lang]))
		{
			return $order_lang;
		}
		try
		{
			if ($member_srl > 0 && self::hasLang())
			{
				$st = \Zittme\Framework\DB::getInstance()->query('SELECT lang FROM commerce_order WHERE member_srl = ? AND lang <> ? ORDER BY order_srl DESC LIMIT 1', [$member_srl, '']);
				$row = $st ? ($st->fetchAll()[0] ?? null) : null;
				$code = (string)($row->lang ?? '');
				if ($code !== '' && isset($supported[$code]))
				{
					return $code;
				}
			}
		}
		catch (\Throwable $e)
		{
		}
		$default = (string)(config('locale.default_lang') ?: 'ko');
		return isset($supported[$default]) ? $default : 'ko';
	}

	public static function text(string $lang_code, string $key): string
	{
		$lang = \Zittme\Framework\Lang::getInstance($lang_code);
		$lang->loadPlugin('commerce');
		$text = $lang->get('commerce.' . $key);
		if (!is_string($text) || $text === '' || $text === 'commerce.' . $key || $text === $key)
		{
			$text = (string)lang('commerce.' . $key);
		}
		return $text;
	}

	protected static function firstUnreviewed(int $order_seller_srl, int $order_srl, int $member_srl): int
	{
		$db = \Zittme\Framework\DB::getInstance();
		$st = $db->query('SELECT DISTINCT item_srl FROM commerce_order_item WHERE order_seller_srl = ? ORDER BY item_srl', [$order_seller_srl]);
		foreach (($st ? $st->fetchAll() : []) as $oi)
		{
			$chk = $db->query('SELECT COUNT(*) AS cnt FROM commerce_review WHERE member_srl = ? AND item_srl = ? AND order_srl = ?', [$member_srl, (int)$oi->item_srl, $order_srl]);
			$found = $chk ? ($chk->fetchAll()[0] ?? null) : null;
			if ((int)($found->cnt ?? 0) === 0)
			{
				return (int)$oi->item_srl;
			}
		}
		return 0;
	}
}
