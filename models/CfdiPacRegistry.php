<?php

namespace Zittme\Modules\Commerce\Models;

class CfdiPacRegistry
{
	protected static $classes = [];

	public static function register(string $class): void
	{
		if (!in_array($class, self::$classes, true))
		{
			self::$classes[] = $class;
		}
	}

	public static function classes(): array
	{
		return self::$classes;
	}
}
