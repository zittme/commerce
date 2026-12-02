@include('_tabs')

@php
$cf_base = getUrl('', 'module', '', 'mid', '', 'act', 'dispCommerceConsole', 'p', 'cfdi');
$cf_join = strpos($cf_base, '?') === false ? '?' : '&';
$cf_statuses = \Zittme\Modules\Commerce\Models\Cfdi::STATUSES;
$cf_total = array_sum($cfdi_list->counts ?? []);
@endphp

<style>
.cf-note { margin: 0 0 16px; padding: 12px 14px; border: 1px solid var(--zmc-line, #e6e3dc); border-left: 3px solid #c0392b; border-radius: var(--zmc-r, 6px); background: var(--zmc-surface, #fff); font-size: 13px; line-height: 1.6; color: var(--zmc-ink, #232a3b); }
.cf-note p { margin: 0; }
.cf-note p + p { margin-top: 6px; color: var(--zmc-sub, #7a7f8c); }
.cf-chips { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 14px; }
.cf-chip { display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 12px; border: 1px solid var(--zmc-line, #e6e3dc); border-radius: 999px; background: var(--zmc-surface, #fff); font-size: 13px; color: var(--zmc-ink, #232a3b) !important; text-decoration: none !important; }
.cf-chip:hover { border-color: var(--zmc-brand, #26345c); }
.cf-chip.is-on { border-color: var(--zmc-brand, #26345c); background: var(--zmc-brand, #26345c); color: #fff !important; }
.cf-chip small { font-size: 12px; opacity: .75; }
.cf-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.cf-table th { padding: 9px 10px; border-bottom: 1px solid var(--zmc-line-strong, #d6d2c8); background: var(--zmc-side, #efede8); font-size: 12px; font-weight: 600; color: var(--zmc-sub, #7a7f8c); text-align: left; white-space: nowrap; }
.cf-table td { padding: 10px; border-bottom: 1px solid var(--zmc-line, #e6e3dc); vertical-align: top; }
.cf-sub { display: block; margin-top: 2px; font-size: 11.5px; color: var(--zmc-sub, #7a7f8c); }
.cf-mono { font-family: ui-monospace, Consolas, monospace; letter-spacing: .02em; }
.cf-st { display: inline-block; padding: 2px 7px; border-radius: 4px; font-size: 11.5px; font-weight: 700; background: var(--zmc-side, #efede8); color: var(--zmc-ink, #232a3b); }
.cf-st.s-requested { background: #eef1f8; color: #26345c; }
.cf-st.s-on_hold { background: #fff4e0; color: #8a5300; }
.cf-st.s-handled { background: #e7f4ec; color: #1d7a45; }
.cf-st.s-rejected { background: #fdecea; color: #b3261e; }
.cf-form { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
.cf-form select, .cf-form input { height: 32px !important; padding: 0 8px !important; font-size: 13px !important; }
.cf-form input { width: 150px; }
.cf-empty { padding: 40px 0; text-align: center; color: var(--zmc-sub, #7a7f8c); }
@media (max-width: 900px) {
	.cf-table thead { display: none; }
	.cf-table, .cf-table tbody, .cf-table tr, .cf-table td { display: block; width: 100%; }
	.cf-table tr { padding: 12px 0; border-bottom: 1px solid var(--zmc-line, #e6e3dc); }
	.cf-table td { padding: 4px 0; border: 0; }
	.cf-form input { width: 100%; }
}
</style>

<div class="rsva">
<div class="cf-note">
	<p>{{ lang('commerce.cfdi_admin_note') }}</p>
	<p>{{ count($cfdi_drivers ?? []) ? lang('commerce.cfg_cfdi_pac_ready') : lang('commerce.cfg_cfdi_pac_none') }}@if (($shop_config->cfdi_enabled ?? 'N') !== 'Y') {{ lang('commerce.cfdi_admin_off') }}@endif</p>
</div>

<div class="cf-chips">
	<a href="{{ $cf_base }}" class="cf-chip {{ $cfdi_status === '' ? 'is-on' : '' }}">{{ lang('commerce.cfdi_all') }} <small>{{ number_format($cf_total) }}</small></a>
	@foreach ($cf_statuses as $cf_s)
	<a href="{{ $cf_base . $cf_join . 'status=' . $cf_s }}" class="cf-chip {{ $cfdi_status === $cf_s ? 'is-on' : '' }}">{{ \Zittme\Modules\Commerce\Models\Cfdi::statusLabel($cf_s) }} <small>{{ number_format((int)($cfdi_list->counts[$cf_s] ?? 0)) }}</small></a>
	@endforeach
</div>

@if (!count($cfdi_list->rows))
<div class="cf-empty">{{ lang('commerce.cfdi_admin_empty') }}</div>
@else
<div style="overflow-x:auto"><table class="cf-table">
	<thead><tr><th>{{ lang('commerce.shop_order_code') }}</th><th>{{ lang('commerce.cfdi_rfc') }} / {{ lang('commerce.cfdi_legal_name') }}</th><th>{{ lang('commerce.cfdi_tax_regime') }} / {{ lang('commerce.cfdi_use') }}</th><th>{{ lang('commerce.cfdi_status') }}</th><th></th></tr></thead>
	<tbody>
		@foreach ($cfdi_list->rows as $cf_row)
		<tr>
			<td>
				<a href="{{ getUrl('', 'module', '', 'mid', '', 'act', 'dispCommerceConsole', 'p', 'order_view', 'order_srl', $cf_row->order_srl) }}"><strong>{{ $cf_row->order_code ?: '-' }}</strong></a>
				<span class="cf-sub">{{ $cf_row->orderer_name }} · {{ zdate($cf_row->regdate, 'Y.m.d H:i') }}</span>
			</td>
			<td>
				<span class="cf-mono">{{ $cf_row->rfc }}</span>
				<span class="cf-sub">{{ $cf_row->legal_name }}</span>
				<span class="cf-sub">CP {{ $cf_row->zipcode }}@if ($cf_row->email) · {{ $cf_row->email }}@endif</span>
			</td>
			<td>
				{{ \Zittme\Modules\Commerce\Models\Cfdi::regimeLabel($cf_row->tax_regime) }}
				<span class="cf-sub">{{ \Zittme\Modules\Commerce\Models\Cfdi::useLabel($cf_row->cfdi_use) }}</span>
			</td>
			<td>
				<span class="cf-st s-{{ $cf_row->status }}">{{ \Zittme\Modules\Commerce\Models\Cfdi::statusLabel($cf_row->status) }}</span>
				@if ($cf_row->admin_memo)<span class="cf-sub">{{ $cf_row->admin_memo }}</span>@endif
			</td>
			<td>
				<form action="{{ getUrl('') }}" method="post" class="cf-form">
					<input type="hidden" name="module" value="admin" />
					<input type="hidden" name="act" value="procCommerceAdminCfdiStatus" />
					<input type="hidden" name="cfdi_srl" value="{{ $cf_row->cfdi_srl }}" />
					<input type="hidden" name="success_return_url" value="{{ getRequestUriByServerEnviroment() }}" />
					<select name="cfdi_status" aria-label="{{ lang('commerce.cfdi_status') }}">
						@foreach ($cf_statuses as $cf_s)<option value="{{ $cf_s }}" @if ($cf_row->status === $cf_s) selected @endif>{{ \Zittme\Modules\Commerce\Models\Cfdi::statusLabel($cf_s) }}</option>@endforeach
					</select>
					<input type="text" name="admin_memo" maxlength="250" value="{{ $cf_row->admin_memo }}" placeholder="{{ lang('commerce.cfdi_memo_ph') }}" />
					<button type="submit" class="rsva-btn rsva-btn-sm rsva-btn-primary">{{ lang('commerce.admin_item_edit_131') }}</button>
				</form>
			</td>
		</tr>
		@endforeach
	</tbody>
</table></div>
@if ($cfdi_list->pages > 1)
<nav class="rsva-pagenav">
	@for ($cf_p = 1; $cf_p <= $cfdi_list->pages; $cf_p++)
	<a href="{{ $cf_base . $cf_join . 'page=' . $cf_p . ($cfdi_status !== '' ? '&status=' . $cfdi_status : '') }}" class="{{ $cf_p === (int)$cfdi_list->page ? 'is-active' : '' }}">{{ $cf_p }}</a>
	@endfor
</nav>
@endif
@endif
</div>
