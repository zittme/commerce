<?php

namespace Zittme\Modules\Commerce\Models;

class Label
{
	public const TYPES = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
	public const MAX_BYTES = 10485760;
	public const MAX_FILES = 10;

	protected const KEY = '/^[a-f0-9]{40}\.(pdf|jpg|jpeg|png|webp)$/';

	protected static function root(): string
	{
		return \RX_BASEDIR . 'files/commerce_private/';
	}

	protected static function dir(int $order_srl): string
	{
		return self::root() . 'labels/' . $order_srl . '/';
	}

	protected static function names(int $order_srl): array
	{
		$file = self::dir($order_srl) . 'names.php';
		$map = is_file($file) ? include $file : [];
		return is_array($map) ? $map : [];
	}

	protected static function saveNames(int $order_srl, array $map): void
	{
		\FileHandler::writeFile(self::dir($order_srl) . 'names.php', '<?php return ' . var_export($map, true) . ';');
	}

	public static function listOf(int $order_srl): array
	{
		$dir = self::dir($order_srl);
		if ($order_srl <= 0 || !is_dir($dir))
		{
			return [];
		}
		$names = self::names($order_srl);
		$out = [];
		foreach (scandir($dir) ?: [] as $key)
		{
			if (!preg_match(self::KEY, $key))
			{
				continue;
			}
			$ext = strtolower(pathinfo($key, \PATHINFO_EXTENSION));
			$out[] = (object)[
				'key' => $key,
				'name' => (string)($names[$key] ?? $key),
				'is_pdf' => $ext === 'pdf',
				'size' => (int)filesize($dir . $key),
				'time' => (int)filemtime($dir . $key),
				'url' => getUrl('', 'module', 'commerce', 'mid', '', 'act', 'dispCommerceAdminLabelFile', 'order_srl', $order_srl, 'key', $key),
			];
		}
		usort($out, function ($a, $b) { return $a->time <=> $b->time; });
		return $out;
	}

	public static function save(int $order_srl, array $file): string
	{
		if ($order_srl <= 0 || ($file['error'] ?? 1) !== \UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? ''))
		{
			return 'commerce.label_msg_fail';
		}
		if ((int)$file['size'] <= 0 || (int)$file['size'] > self::MAX_BYTES)
		{
			return 'commerce.label_msg_size';
		}
		$ext = strtolower(pathinfo((string)$file['name'], \PATHINFO_EXTENSION));
		if (!isset(self::TYPES[$ext]))
		{
			return 'commerce.label_msg_type';
		}
		$head = (string)file_get_contents($file['tmp_name'], false, null, 0, 8);
		$ok = $ext === 'pdf' ? strpos($head, '%PDF') === 0 : @getimagesize($file['tmp_name']) !== false;
		if (!$ok)
		{
			return 'commerce.label_msg_type';
		}
		if (count(self::listOf($order_srl)) >= self::MAX_FILES)
		{
			return 'commerce.label_msg_many';
		}
		$dir = self::dir($order_srl);
		if (!is_dir($dir))
		{
			\FileHandler::makeDir($dir);
		}
		if (!is_file(self::root() . '.htaccess'))
		{
			\FileHandler::writeFile(self::root() . '.htaccess', "Require all denied\nDeny from all\n");
		}
		$key = bin2hex(random_bytes(20)) . '.' . $ext;
		if (!move_uploaded_file($file['tmp_name'], $dir . $key))
		{
			return 'commerce.label_msg_fail';
		}
		@chmod($dir . $key, 0644);
		$names = self::names($order_srl);
		$names[$key] = mb_substr(trim(strip_tags(basename((string)$file['name']))), 0, 120);
		self::saveNames($order_srl, $names);
		return '';
	}

	public static function path(int $order_srl, string $key): string
	{
		$key = basename($key);
		if ($order_srl <= 0 || !preg_match(self::KEY, $key))
		{
			return '';
		}
		$path = self::dir($order_srl) . $key;
		return is_file($path) ? $path : '';
	}

	public static function remove(int $order_srl, string $key): bool
	{
		$path = self::path($order_srl, $key);
		if ($path === '')
		{
			return false;
		}
		@unlink($path);
		$names = self::names($order_srl);
		unset($names[basename($key)]);
		self::saveNames($order_srl, $names);
		return true;
	}
}
