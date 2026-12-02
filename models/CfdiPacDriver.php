<?php

namespace Zittme\Modules\Commerce\Models;

interface CfdiPacDriver
{
	public function name(): string;

	public function title(): string;

	public function isConfigured(): bool;

	/**
	 * $request 는 commerce_cfdi 한 행, $order 는 commerce_order 한 행이다.
	 * 성공하면 ['uuid' => 접수번호, 'xml' => 원본, 'pdf' => 내려받기 주소] 를, 실패하면 ['error' => 사유] 를 돌려준다.
	 */
	public function issue(object $request, object $order, array $items): array;

	/**
	 * $reason 은 SAT 취소 사유 코드(01~04), 01 이면 $replacement_uuid 가 필요하다.
	 */
	public function cancel(object $request, string $reason, string $replacement_uuid = ''): array;

	public function status(object $request): array;
}
