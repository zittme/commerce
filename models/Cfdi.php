<?php

namespace Zittme\Modules\Commerce\Models;

class Cfdi
{
	public const STATUSES = ['requested', 'on_hold', 'handled', 'rejected'];

	public const TAX_REGIMES = ['601', '603', '605', '606', '607', '608', '610', '611', '612', '614', '615', '616', '620', '621', '622', '623', '624', '625', '626'];

	public const CFDI_USES = ['G01', 'G02', 'G03', 'I01', 'I02', 'I03', 'I04', 'I05', 'I06', 'I07', 'I08', 'D01', 'D02', 'D03', 'D04', 'D05', 'D06', 'D07', 'D08', 'D09', 'D10', 'S01'];

	protected static $ready = null;

	public static function enabled(): bool
	{
		return (Config::getConfig()->cfdi_enabled ?? 'N') === 'Y' && self::ready();
	}

	public static function ready(): bool
	{
		if (self::$ready === null)
		{
			try
			{
				$db = \Zittme\Framework\DB::getInstance();
				foreach (['commerce_cfdi', 'commerce_cfdi_profile'] as $table)
				{
					$st = $db->query('SELECT 1 AS ok FROM ' . $table . ' LIMIT 1');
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

	public static function regimeLabel(string $code): string
	{
		$text = lang('commerce.cfdi_regime_' . $code);
		return $code . ' ' . ($text !== 'cfdi_regime_' . $code && $text !== 'commerce.cfdi_regime_' . $code ? $text : '');
	}

	public static function useLabel(string $code): string
	{
		$text = lang('commerce.cfdi_use_' . $code);
		return $code . ' ' . ($text !== 'cfdi_use_' . $code && $text !== 'commerce.cfdi_use_' . $code ? $text : '');
	}

	public static function statusLabel(string $status): string
	{
		return (string)lang('commerce.cfdi_status_' . (in_array($status, self::STATUSES, true) ? $status : 'requested'));
	}

	public static function fromInput(string $prefix = 'cfdi_'): object
	{
		$rfc = strtoupper(preg_replace('/\s+/', '', (string)\Context::get($prefix . 'rfc')));
		return (object)[
			'rfc' => mb_substr($rfc, 0, 13),
			'legal_name' => mb_substr(trim(preg_replace('/\s+/u', ' ', (string)\Context::get($prefix . 'legal_name'))), 0, 254),
			'tax_regime' => substr(trim((string)\Context::get($prefix . 'tax_regime')), 0, 3),
			'cfdi_use' => strtoupper(substr(trim((string)\Context::get($prefix . 'cfdi_use')), 0, 4)),
			'zipcode' => substr(preg_replace('/[^0-9]/', '', (string)\Context::get($prefix . 'zipcode')), 0, 5),
			'email' => mb_substr(trim((string)\Context::get($prefix . 'email')), 0, 120),
		];
	}

	public static function validate(object $data): string
	{
		if (!preg_match('/^[A-ZÑ&]{3,4}[0-9]{6}[A-Z0-9]{3}$/u', $data->rfc))
		{
			return 'cfdi_err_rfc';
		}
		if ($data->legal_name === '')
		{
			return 'cfdi_err_name';
		}
		if (!in_array($data->tax_regime, self::TAX_REGIMES, true))
		{
			return 'cfdi_err_regime';
		}
		if (!in_array($data->cfdi_use, self::CFDI_USES, true))
		{
			return 'cfdi_err_use';
		}
		if (!preg_match('/^[0-9]{5}$/', $data->zipcode))
		{
			return 'cfdi_err_zip';
		}
		if ($data->email !== '' && !filter_var($data->email, FILTER_VALIDATE_EMAIL))
		{
			return 'cfdi_err_email';
		}
		return '';
	}

	public static function profile(int $member_srl): ?object
	{
		if ($member_srl <= 0 || !self::ready())
		{
			return null;
		}
		$st = \Zittme\Framework\DB::getInstance()->query('SELECT * FROM commerce_cfdi_profile WHERE member_srl = ?', [$member_srl]);
		$row = $st ? ($st->fetchAll()[0] ?? null) : null;
		return $row ?: null;
	}

	public static function saveProfile(int $member_srl, object $data): void
	{
		if ($member_srl <= 0 || !self::ready())
		{
			return;
		}
		$db = \Zittme\Framework\DB::getInstance();
		$now = date('YmdHis');
		$args = [$data->rfc, $data->legal_name, $data->tax_regime, $data->cfdi_use, $data->zipcode, $data->email, $now];
		if (self::profile($member_srl))
		{
			$db->query('UPDATE commerce_cfdi_profile SET rfc = ?, legal_name = ?, tax_regime = ?, cfdi_use = ?, zipcode = ?, email = ?, last_update = ? WHERE member_srl = ?', array_merge($args, [$member_srl]));
		}
		else
		{
			$db->query('INSERT INTO commerce_cfdi_profile (rfc, legal_name, tax_regime, cfdi_use, zipcode, email, last_update, member_srl) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', array_merge($args, [$member_srl]));
		}
	}

	public static function deleteProfile(int $member_srl): void
	{
		if ($member_srl > 0 && self::ready())
		{
			\Zittme\Framework\DB::getInstance()->query('DELETE FROM commerce_cfdi_profile WHERE member_srl = ?', [$member_srl]);
		}
	}

	public static function forOrder(int $order_srl): ?object
	{
		if ($order_srl <= 0 || !self::ready())
		{
			return null;
		}
		$st = \Zittme\Framework\DB::getInstance()->query('SELECT * FROM commerce_cfdi WHERE order_srl = ?', [$order_srl]);
		$row = $st ? ($st->fetchAll()[0] ?? null) : null;
		return $row ?: null;
	}

	public static function request(int $order_srl, int $member_srl, object $data): bool
	{
		if ($order_srl <= 0 || !self::ready() || self::forOrder($order_srl))
		{
			return false;
		}
		$now = date('YmdHis');
		\Zittme\Framework\DB::getInstance()->query('INSERT INTO commerce_cfdi (cfdi_srl, order_srl, member_srl, rfc, legal_name, tax_regime, cfdi_use, zipcode, email, status, pac, pac_ref, admin_memo, regdate, last_update) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
			[getNextSequence(), $order_srl, $member_srl, $data->rfc, $data->legal_name, $data->tax_regime, $data->cfdi_use, $data->zipcode, $data->email, 'requested', '', '', '', $now, $now]);
		return (bool)self::forOrder($order_srl);
	}

	public static function setStatus(int $cfdi_srl, string $status, string $memo): bool
	{
		if ($cfdi_srl <= 0 || !in_array($status, self::STATUSES, true) || !self::ready())
		{
			return false;
		}
		\Zittme\Framework\DB::getInstance()->query('UPDATE commerce_cfdi SET status = ?, admin_memo = ?, last_update = ? WHERE cfdi_srl = ?', [$status, mb_substr(trim($memo), 0, 250), date('YmdHis'), $cfdi_srl]);
		return true;
	}

	public static function getList(string $status, int $page, int $per_page = 30): object
	{
		$out = (object)['rows' => [], 'total' => 0, 'page' => max(1, $page), 'pages' => 1, 'counts' => []];
		if (!self::ready())
		{
			return $out;
		}
		$db = \Zittme\Framework\DB::getInstance();
		foreach (self::STATUSES as $s)
		{
			$st = $db->query('SELECT COUNT(*) AS cnt FROM commerce_cfdi WHERE status = ?', [$s]);
			$out->counts[$s] = (int)(($st ? ($st->fetchAll()[0] ?? null) : null)->cnt ?? 0);
		}
		$where = in_array($status, self::STATUSES, true) ? ' WHERE status = ?' : '';
		$args = $where !== '' ? [$status] : [];
		$out->total = $where !== '' ? ($out->counts[$status] ?? 0) : array_sum($out->counts);
		$out->pages = max(1, (int)ceil($out->total / $per_page));
		$out->page = min($out->page, $out->pages);
		$offset = ($out->page - 1) * $per_page;
		$st = $db->query('SELECT * FROM commerce_cfdi' . $where . ' ORDER BY cfdi_srl DESC LIMIT ' . (int)$offset . ', ' . (int)$per_page, $args);
		$out->rows = $st ? $st->fetchAll() : [];
		foreach ($out->rows as $row)
		{
			$ost = $db->query('SELECT order_code, payment_price, currency, status, orderer_name FROM commerce_order WHERE order_srl = ?', [(int)$row->order_srl]);
			$order = $ost ? ($ost->fetchAll()[0] ?? null) : null;
			$row->order_code = (string)($order->order_code ?? '');
			$row->payment_price = (int)($order->payment_price ?? 0);
			$row->currency = (string)($order->currency ?? '');
			$row->order_status = (string)($order->status ?? '');
			$row->orderer_name = (string)($order->orderer_name ?? '');
		}
		return $out;
	}

	public static function driver(): ?CfdiPacDriver
	{
		$name = (string)(Config::getConfig()->cfdi_pac ?? '');
		$drivers = self::drivers();
		return isset($drivers[$name]) ? $drivers[$name] : null;
	}

	public static function drivers(): array
	{
		$out = [];
		foreach (CfdiPacRegistry::classes() as $class)
		{
			if (is_subclass_of($class, CfdiPacDriver::class))
			{
				$driver = new $class();
				$out[$driver->name()] = $driver;
			}
		}
		return $out;
	}
}
