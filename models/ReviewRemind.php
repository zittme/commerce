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
		foreach ($rows as $row)
		{
			$mark = $db->query('UPDATE commerce_order_seller SET review_reminded = ? WHERE order_seller_srl = ? AND review_reminded = ?', ['Y', (int)$row->order_seller_srl, 'N']);
			if (!$mark || $mark->rowCount() < 1)
			{
				continue;
			}
			$st = $db->query('SELECT member_srl, order_code, status FROM commerce_order WHERE order_srl = ?', [(int)$row->order_srl]);
			$order = $st ? $st->fetch() : null;
			if (!$order || (int)$order->member_srl <= 0 || $order->status !== 'paid')
			{
				continue;
			}
			$target = self::firstUnreviewed((int)$row->order_seller_srl, (int)$row->order_srl, (int)$order->member_srl);
			if ($target <= 0)
			{
				continue;
			}
			Notify::send((int)$order->member_srl, sprintf(lang('commerce.nc_review_remind'), (string)$order->order_code), Notify::itemUrl($target) . '#shpReviews');
			$sent++;
		}
		return $sent;
	}

	protected static function firstUnreviewed(int $order_seller_srl, int $order_srl, int $member_srl): int
	{
		$db = \Zittme\Framework\DB::getInstance();
		$st = $db->query('SELECT DISTINCT item_srl FROM commerce_order_item WHERE order_seller_srl = ? ORDER BY item_srl', [$order_seller_srl]);
		foreach (($st ? $st->fetchAll() : []) as $oi)
		{
			$chk = $db->query('SELECT COUNT(*) AS cnt FROM commerce_review WHERE member_srl = ? AND item_srl = ? AND order_srl = ?', [$member_srl, (int)$oi->item_srl, $order_srl]);
			$found = $chk ? $chk->fetch() : null;
			if ((int)($found->cnt ?? 0) === 0)
			{
				return (int)$oi->item_srl;
			}
		}
		return 0;
	}
}
