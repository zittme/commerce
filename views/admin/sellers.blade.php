@include('_tabs')

@php
$mk_tabs = ['' => lang('commerce.mk_all'), 'pending' => lang('commerce.mk_st_pending'), 'approved' => lang('commerce.mk_st_approved'), 'suspended' => lang('commerce.mk_st_suspended'), 'rejected' => lang('commerce.mk_st_rejected')];
$mk_base = getUrl('', 'module', '', 'mid', '', 'act', 'dispCommerceConsole', 'p', 'sellers');
$mk_default_text = rtrim(rtrim(number_format((float)$mk_default_rate, 2, '.', ''), '0'), '.');
@endphp

<style>
.mk-tabs { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin: 0 0 14px; }
.mk-tabs a { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid var(--zmc-line-strong, #d6d2c8); border-radius: 5px; font-size: 13px; color: var(--zmc-ink, #232a3b) !important; text-decoration: none !important; background: var(--zmc-surface, #fff); }
.mk-tabs a.is-on { background: var(--zmc-brand, #26345c); border-color: var(--zmc-brand, #26345c); color: var(--zmc-on-brand, #fff8e6) !important; }
.mk-tabs a.is-hot b { color: var(--zmc-bad, #b33a2e); }
.mk-tabs a.is-on b { color: inherit; }
.mk-list { display: flex; flex-direction: column; gap: 12px; }
.mk-card { padding: 16px 18px; border: 1px solid var(--zmc-line, #e6e3dc); border-radius: var(--zmc-r, 6px); background: var(--zmc-surface, #fff); }
.mk-card-head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; margin-bottom: 10px; }
.mk-card-head b { font-size: 15px; }
.mk-sub { font-size: 12.5px; color: var(--zmc-sub, #7a7f8c); }
.mk-badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11.5px; font-weight: 700; background: var(--zmc-side, #efede8); }
.mk-badge.is-pending { background: var(--zmc-warn-soft, #fbefd6); color: var(--zmc-warn, #a3690c); }
.mk-badge.is-approved { background: var(--zmc-ok-soft, #e7f2e8); color: var(--zmc-ok, #3f8a54); }
.mk-badge.is-suspended, .mk-badge.is-rejected { background: var(--zmc-bad-soft, #fbe6e2); color: var(--zmc-bad, #b33a2e); }
.mk-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 6px 16px; margin: 0; font-size: 13px; }
.mk-info div { display: flex; gap: 8px; min-width: 0; }
.mk-info dt { flex: none; width: 92px; color: var(--zmc-sub, #7a7f8c); }
.mk-info dd { margin: 0; min-width: 0; overflow-wrap: anywhere; }
.mk-info .mk-store { grid-column: 1 / -1; }
.mk-info .mk-store dd { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; }
.mk-intro { margin: 10px 0 0; padding: 10px 12px; border-radius: 5px; background: var(--zmc-bg, #f7f6f3); font-size: 13px; white-space: pre-line; }
.mk-acts { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 12px; padding-top: 12px; border-top: 1px dashed var(--zmc-line, #e6e3dc); }
.mk-acts form { display: inline-flex; flex-wrap: wrap; gap: 6px; align-items: center; margin: 0; max-width: 100%; }
.mk-acts input[type=text], .mk-acts input[type=number] { width: auto; padding: 5px 8px !important; font-size: 13px !important; }
.mk-acts .mk-until { display: inline-flex; flex: 1 1 100%; gap: 6px; align-items: center; margin: 0; font-size: 12.5px; font-weight: 400; color: var(--zmc-sub, #7a7f8c); }
.mk-acts .mk-until span { flex: 0 0 auto; font-weight: 400; white-space: nowrap; }
.mk-acts form input[type=text] { flex: 1 1 160px; min-width: 0; }
.mk-acts .mk-until input { flex: 1 1 auto; min-width: 0; width: auto; padding: 5px 8px !important; font-size: 13px !important; }
.mk-manage { margin-top: 12px; padding-top: 12px; border-top: 1px dashed var(--zmc-line, #e6e3dc); }
.mk-manage > summary { cursor: pointer; font-size: 13px; font-weight: 700; color: var(--zmc-ink, #232a3b); }
.mk-manage h4 { margin: 16px 0 8px; font-size: 13px; font-weight: 700; }
.mk-edit-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px 14px; }
.mk-edit-grid label { display: flex; flex-direction: column; gap: 4px; margin: 0; font-size: 12.5px; color: var(--zmc-sub, #7a7f8c); }
.mk-edit-grid label.is-wide { grid-column: 1 / -1; }
.mk-edit-grid input, .mk-edit-grid select, .mk-edit-grid textarea { width: 100%; box-sizing: border-box; font-size: 13px; color: var(--zmc-ink, #232a3b); }
.mk-edit-foot { margin-top: 12px; }
.mk-delete { margin-top: 16px; padding: 12px 14px; border: 1px solid var(--zmc-bad-soft, #fbe6e2); border-radius: var(--zmc-r, 6px); }
.mk-delete h4 { margin: 0 0 6px; color: var(--zmc-bad, #b33a2e); }
.mk-delete p { margin: 0 0 8px; }
.mk-delete form { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin: 0; }
.mk-delete input[type=text] { flex: 1 1 200px; min-width: 0; max-width: 320px; padding: 5px 8px !important; font-size: 13px !important; }
.mk-empty { padding: 40px 20px; text-align: center; color: var(--zmc-sub, #7a7f8c); }
.mk-bulk { margin: 0 0 14px; padding: 12px 16px; border: 1px solid var(--zmc-line, #e6e3dc); border-radius: var(--zmc-r, 6px); background: var(--zmc-surface, #fff); }
.mk-bulk > summary { cursor: pointer; font-size: 13.5px; font-weight: 700; color: var(--zmc-ink, #232a3b); }
.mk-bulk > p { margin: 8px 0 10px; }
.mk-bulk-scope { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 18px; margin: 0 0 12px; font-size: 13px; }
.mk-bulk-scope label { display: inline-flex; align-items: center; gap: 6px; margin: 0; color: var(--zmc-ink, #232a3b); }
.mk-bulk-scope input[type=radio], .mk-card-head .mk-bulk-pick { width: auto; height: auto; margin: 0; }
.mk-bulk-dlg { width: min(640px, calc(100vw - 32px)); max-height: calc(100vh - 64px); padding: 20px 22px; border: 1px solid var(--zmc-line, #e6e3dc); border-radius: var(--zmc-r, 6px); background: var(--zmc-surface, #fff); color: var(--zmc-ink, #232a3b); box-sizing: border-box; }
.mk-bulk-dlg::backdrop { background: rgba(0, 0, 0, .45); }
.mk-bulk-dlg h4 { margin: 0 0 6px; font-size: 15px; }
.mk-bulk-table { max-height: 50vh; overflow: auto; margin: 12px 0 0; border: 1px solid var(--zmc-line, #e6e3dc); border-radius: 5px; }
.mk-bulk-table table { width: 100%; border-collapse: collapse; font-size: 13px; }
.mk-bulk-table th, .mk-bulk-table td { padding: 8px 10px; border-bottom: 1px solid var(--zmc-line, #e6e3dc); text-align: left; vertical-align: top; }
.mk-bulk-table th { position: sticky; top: 0; background: var(--zmc-side, #efede8); font-weight: 700; }
.mk-bulk-table s { color: var(--zmc-sub, #7a7f8c); }
.mk-bulk-table tr.is-same td { color: var(--zmc-sub, #7a7f8c); }
.mk-bulk-dlg-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
</style>

<div class="rsva">
	<nav class="mk-tabs">
		@foreach ($mk_tabs as $mk_key => $mk_label)
		<a href="{{ $mk_base }}{{ $mk_key !== '' ? '&f_status=' . $mk_key : '' }}" class="{{ $mk_status === $mk_key ? 'is-on' : '' }} {{ $mk_key === 'pending' && ($mk_counts['pending'] ?? 0) > 0 ? 'is-hot' : '' }}">{{ $mk_label }} <b>{{ number_format($mk_counts[$mk_key] ?? 0) }}</b></a>
		@endforeach
		<form method="get" action="{{ getUrl('') }}" style="margin:0 0 0 auto">
			<input type="hidden" name="act" value="dispCommerceConsole" /><input type="hidden" name="p" value="sellers" />
			@if ($mk_status !== '')<input type="hidden" name="f_status" value="{{ $mk_status }}" />@endif
			<input type="search" name="q" value="{{ $mk_q }}" placeholder="{{ lang('commerce.mk_search_ph') }}" />
		</form>
		<a class="rsva-btn rsva-btn-sm" href="{{ getUrl('', 'module', 'commerce', 'mid', '', 'act', 'dispCommerceAdminExportSellers', 'f_status', $mk_status, 'q', $mk_q) }}" data-zmc-keep>{{ lang('commerce.su_export') }}</a>
	</nav>

	@if ($mk_is_root && !empty($mk_sellers))
	<details class="mk-bulk" id="mkBulk">
		<summary>{{ lang('commerce.mk_bulk_title') }}</summary>
		<p class="mk-sub">{{ lang('commerce.mk_bulk_help') }}</p>
		<div class="mk-bulk-scope">
			<label><input type="radio" name="mk_bulk_scope" value="picked" checked /> {{ lang('commerce.mk_bulk_scope_picked') }} <b id="mkBulkPicked">0</b></label>
			<label><input type="radio" name="mk_bulk_scope" value="filter" /> {{ $mk_q !== '' || $mk_status !== '' ? lang('commerce.mk_bulk_scope_filter') : lang('commerce.mk_bulk_scope_all') }}</label>
			<button type="button" class="rsva-btn rsva-btn-sm" id="mkBulkAll">{{ lang('commerce.mk_bulk_pick_page') }}</button>
		</div>
		<div class="mk-edit-grid">
			<label><span>{{ lang('commerce.mk_f_ship_fee') }}</span><input type="text" inputmode="decimal" id="mkBulkFee" placeholder="{{ lang('commerce.mk_bulk_keep') }}" /></label>
			<label><span>{{ lang('commerce.mk_f_free_over') }}</span><input type="text" inputmode="decimal" id="mkBulkFree" placeholder="{{ lang('commerce.mk_bulk_keep') }}" /></label>
		</div>
		<div class="mk-edit-foot"><button type="button" class="rsva-btn rsva-btn-sm rsva-btn-primary" id="mkBulkPreview">{{ lang('commerce.mk_bulk_preview') }}</button></div>
	</details>
	<dialog class="mk-bulk-dlg" id="mkBulkDlg" aria-labelledby="mkBulkDlgTitle">
		<h4 id="mkBulkDlgTitle">{{ lang('commerce.mk_bulk_confirm_title') }}</h4>
		<p class="mk-sub" id="mkBulkSummary"></p>
		<div class="mk-bulk-table"><table><thead><tr><th>{{ lang('commerce.mk_bulk_col_shop') }}</th><th>{{ lang('commerce.mk_f_ship_fee') }}</th><th>{{ lang('commerce.mk_f_free_over') }}</th></tr></thead><tbody id="mkBulkRows"></tbody></table></div>
		<div class="mk-bulk-dlg-foot"><button type="button" class="rsva-btn rsva-btn-sm" id="mkBulkCancel">{{ lang('commerce.mk_bulk_cancel') }}</button><button type="button" class="rsva-btn rsva-btn-sm rsva-btn-primary" id="mkBulkApply">{{ lang('commerce.mk_bulk_apply') }}</button></div>
	</dialog>
	@endif
	@if (!empty($mk_conflicts))
	<div class="rsva-panel" style="border-color:var(--zmc-bad, #b33a2e)"><p style="margin:0;font-size:13px;color:var(--zmc-bad, #b33a2e)">{{ lang('commerce.su_conflict_title') }} @foreach ($mk_conflicts as $mk_c)<b>{{ $mk_c->shop_id }}</b> ({{ $mk_c->shop_name }})@if (!$loop->last), @endif @endforeach</p></div>
	@endif
	@if (empty($mk_sellers))
	<div class="rsva-panel"><p class="mk-empty">{{ lang('commerce.mk_empty_sellers') }}</p></div>
	@else
	<div class="mk-list">
		@foreach ($mk_sellers as $s)
		<div class="mk-card">
			<div class="mk-card-head">
				@if ($mk_is_root)<input type="checkbox" class="mk-bulk-pick" value="{{ $s->seller_srl }}" aria-label="{{ $s->shop_name }}" />@endif<b>{{ $s->shop_name }}</b>
				<span class="mk-badge is-{{ $s->status }}">{{ lang('commerce.mk_st_' . $s->status) }}</span>@if ($s->suspend_until_text !== '')<span class="mk-sub">{{ sprintf(lang('commerce.mk_suspend_until_note'), $s->suspend_until_text) }}</span>@endif
				<span class="mk-sub">{{ $s->nick_name ?: '#' . $s->member_srl }}@if ($s->user_id) ({{ $s->user_id }})@endif · {{ lang('commerce.mk_applied_at') }} {{ $s->regdate_text }}</span>
			</div>
			<dl class="mk-info">
				<div><dt>{{ lang('commerce.mk_f_biz_name') }}</dt><dd>{{ $s->biz_name }}</dd></div>
				<div><dt>{{ lang('commerce.mk_f_ceo_name') }}</dt><dd>{{ $s->ceo_name }}</dd></div>
				<div><dt>{{ lang('commerce.mk_f_biz_no') }}</dt><dd>{{ $s->biz_no }}</dd></div>
				<div><dt>{{ lang('commerce.mk_f_mailorder_no') }}</dt><dd>{{ $s->mailorder_no }}</dd></div>
				<div><dt>{{ lang('commerce.mk_f_tel') }}</dt><dd>{{ $s->tel }}</dd></div>
				<div><dt>{{ lang('commerce.mk_f_email') }}</dt><dd>{{ $s->email }}</dd></div>
				<div><dt>{{ lang('commerce.mk_f_biz_address') }}</dt><dd>{{ $s->biz_address }}</dd></div>
				<div><dt>{{ lang('commerce.mk_f_bank') }}</dt><dd>{{ $s->bank_name }} {{ $s->bank_account }} ({{ $s->bank_holder }})</dd></div>
				<div><dt>{{ lang('commerce.mk_f_ship_fee') }}</dt><dd>{{ $s->ship_fee_text }}@if ($s->free_over_text !== '') · {{ sprintf(lang('commerce.mk_free_over'), $s->free_over_text) }}@endif</dd></div>
				<div><dt>{{ lang('commerce.mk_f_commission') }}</dt><dd>{{ $s->effective_rate }}%@if ($s->rate_text === '') <span class="mk-sub">({{ lang('commerce.mk_rate_default') }})</span>@endif</dd></div>
				@foreach ($s->extra_list as $mk_x)
				<div><dt>{{ $mk_x->label }}</dt><dd>@if ($mk_x->file_url !== '')<a href="{{ $mk_x->file_url }}" target="_blank" rel="noopener">{{ lang('commerce.af_file_view') }}</a>@else{{ $mk_x->value }}@endif</dd></div>
				@endforeach
				@if ($s->staff_count > 0)<div><dt>{{ lang('commerce.ss_count') }}</dt><dd>{{ number_format($s->staff_count) }}</dd></div>@endif
				@if ($s->store_full !== '')
				<div class="mk-store"><dt>{{ lang('commerce.su_col_store_url') }}</dt><dd><a href="{{ $s->store_full }}" target="_blank" rel="noopener">{{ $s->store_full }}</a> <button type="button" class="rsva-btn rsva-btn-sm" data-qr-url="{{ $s->store_full }}" data-qr-name="{{ $s->shop_id }}" data-qr-title="{{ $s->shop_name }}">{{ lang('commerce.qr_short') }}</button></dd></div>
				@endif
			</dl>
			@if (trim((string)$s->intro) !== '')<p class="mk-intro">{{ $s->intro }}</p>@endif
			@if ($s->status === 'rejected' && trim((string)$s->reject_reason) !== '')<p class="mk-sub" style="margin:8px 0 0">{{ lang('commerce.mk_reject_reason') }}: {{ $s->reject_reason }}</p>@endif
			@if ($s->carry > 0)<p class="mk-sub" style="margin:0 0 6px;color:var(--zmc-bad, #b33a2e)">{{ lang('commerce.sc_carry_balance') }} {{ $s->carry_text }}</p>@endif
			<div class="mk-acts">
				@if ($s->status !== 'approved')
				<form action="{{ getUrl('') }}" method="post" onsubmit="return confirm('{{ lang('commerce.mk_ask_approve') }}')">
					<input type="hidden" name="module" value="admin" /><input type="hidden" name="act" value="procCommerceAdminSellerStatus" />
					<input type="hidden" name="seller_srl" value="{{ $s->seller_srl }}" /><input type="hidden" name="status" value="approved" />
					<button type="submit" class="rsva-btn rsva-btn-sm rsva-btn-primary">{{ lang('commerce.mk_do_approve') }}</button>
				</form>
				@endif
				@if ($s->status === 'pending')
				<form action="{{ getUrl('') }}" method="post">
					<input type="hidden" name="module" value="admin" /><input type="hidden" name="act" value="procCommerceAdminSellerStatus" />
					<input type="hidden" name="seller_srl" value="{{ $s->seller_srl }}" /><input type="hidden" name="status" value="rejected" />
					<input type="text" name="reason" maxlength="250" placeholder="{{ lang('commerce.mk_reject_reason') }}" />
					<button type="submit" class="rsva-btn rsva-btn-sm rsva-btn-danger">{{ lang('commerce.mk_do_reject') }}</button>
				</form>
				@endif
				@if ($s->status === 'approved')
				<form action="{{ getUrl('') }}" method="post" data-ask="{{ $s->carry > 0 ? sprintf(lang('commerce.sc_warn_carry_status'), $s->carry_text) : lang('commerce.mk_ask_suspend') }}" onsubmit="return confirm(this.dataset.ask)">
					<input type="hidden" name="module" value="admin" /><input type="hidden" name="act" value="procCommerceAdminSellerStatus" />
					<input type="hidden" name="seller_srl" value="{{ $s->seller_srl }}" /><input type="hidden" name="status" value="suspended" />@if ($s->carry > 0)<input type="hidden" name="carry_ok" value="Y" />@endif
					<input type="text" name="reason" maxlength="250" placeholder="{{ lang('commerce.mk_suspend_reason') }}" />
					@if ($mk_can_until)<label class="mk-until"><span>{{ lang('commerce.mk_suspend_until') }}</span><input type="date" name="suspend_until" min="{{ date('Y-m-d', strtotime('+1 day')) }}" title="{{ lang('commerce.mk_suspend_until_help') }}" /></label>@endif
					<button type="submit" class="rsva-btn rsva-btn-sm rsva-btn-danger">{{ lang('commerce.mk_do_suspend') }}</button>
				</form>
				<a class="rsva-btn rsva-btn-sm" href="{{ getUrl('', 'module', '', 'mid', '', 'act', 'dispCommerceConsole', 'p', 'items', 'f_seller', $s->seller_srl) }}">{{ lang('commerce.mk_see_items') }}</a>
				<a class="rsva-btn rsva-btn-sm" href="{{ getUrl('', 'module', '', 'mid', '', 'act', 'dispCommerceConsole', 'p', 'settlements', 'f_seller', $s->seller_srl) }}">{{ lang('commerce.admin_menu_settlements') }}</a>
				@endif
				<form action="{{ getUrl('') }}" method="post" style="margin-left:auto">
					<input type="hidden" name="module" value="admin" /><input type="hidden" name="act" value="procCommerceAdminSellerCommission" />
					<input type="hidden" name="seller_srl" value="{{ $s->seller_srl }}" />
					<label class="mk-sub" style="margin:0">{{ lang('commerce.mk_f_commission') }}</label>
					<input type="number" name="commission_rate" min="0" max="100" step="0.01" value="{{ $s->rate_text }}" placeholder="{{ $mk_default_text }}" style="width:90px" />
					<span class="mk-sub">%</span>
					<button type="submit" class="rsva-btn rsva-btn-sm">{{ lang('commerce.mk_save') }}</button>
				</form>
			</div>
			@if ($mk_is_root && !empty($s->edit_fields))
			<details class="mk-manage">
				<summary>{{ lang('commerce.mk_manage') }}</summary>
				<form action="{{ getUrl('') }}" method="post" enctype="multipart/form-data" class="mk-edit">
					<input type="hidden" name="module" value="admin" /><input type="hidden" name="act" value="procCommerceAdminUpdateSeller" />
					<input type="hidden" name="seller_srl" value="{{ $s->seller_srl }}" />
					@foreach ($s->edit_fields as $mk_sec => $mk_list)
					@if (count($mk_list))
					<h4>{{ Zittme\Modules\Commerce\Models\ApplyForm::sectionLabel($mk_sec) }}</h4>
					<div class="mk-edit-grid">
						@foreach ($mk_list as $mk_f)
						@if ($mk_f->key !== 'shop_id')
						<label class="{{ $mk_f->type === 'textarea' ? 'is-wide' : '' }}"><span>{{ $mk_f->label }}</span>
							@if ($mk_f->type === 'textarea')
							<textarea name="{{ $mk_f->name }}" rows="3" maxlength="{{ $mk_f->max }}">{{ $mk_f->value }}</textarea>
							@elseif ($mk_f->type === 'select')
							<select name="{{ $mk_f->name }}"><option value=""></option>@foreach ($mk_f->options as $mk_o)<option value="{{ $mk_o }}" @if ($mk_f->value === $mk_o) selected @endif>{{ $mk_o }}</option>@endforeach</select>
							@elseif ($mk_f->type === 'file')
							<input type="file" name="{{ $mk_f->name }}" accept=".pdf,.jpg,.jpeg,.png,.webp" />@if ($mk_f->file_url !== '')<a href="{{ $mk_f->file_url }}" target="_blank" rel="noopener" class="mk-sub">{{ lang('commerce.af_file_view') }}</a>@endif
							@else
							<input type="{{ $mk_f->input === 'email' ? 'email' : 'text' }}" name="{{ $mk_f->name }}" maxlength="{{ $mk_f->max }}" value="{{ $mk_f->value }}" />
							@endif
						</label>
						@endif
						@endforeach
					</div>
					@endif
					@endforeach
					<h4>{{ lang('commerce.mk_ship_policy') }}</h4>
					<div class="mk-edit-grid">
						<label><span>{{ lang('commerce.mk_f_ship_fee') }}</span><input type="text" inputmode="decimal" name="ship_fee" value="{{ \Zittme\Modules\Commerce\Models\Money::minorToInput((int)$s->ship_fee) }}" /></label>
						<label><span>{{ lang('commerce.mk_f_free_over') }}</span><input type="text" inputmode="decimal" name="free_ship_over" value="{{ (int)$s->free_ship_over > 0 ? \Zittme\Modules\Commerce\Models\Money::minorToInput((int)$s->free_ship_over) : '' }}" placeholder="0" /></label>
					</div>
					<p class="mk-sub">{{ sprintf(lang('commerce.mk_ship_policy_help'), shop_money_base((int)($shop_config->default_ship_fee ?? 0))) }}</p>
					<div class="mk-edit-foot"><button type="submit" class="rsva-btn rsva-btn-sm rsva-btn-primary">{{ lang('commerce.mk_save') }}</button></div>
				</form>
				<div class="mk-delete">
					<h4>{{ lang('commerce.mk_delete_title') }}</h4>
					@if ($s->usage['orders'] > 0 || $s->usage['settlements'] > 0 || $s->usage['carry'] > 0)
					<p class="mk-sub">{{ sprintf(lang('commerce.mk_msg_delete_blocked'), number_format($s->usage['orders']), number_format($s->usage['settlements'])) }}</p>
					@else
					<p class="mk-sub">{{ sprintf(lang('commerce.mk_delete_desc'), number_format($s->usage['items'])) }}</p>
					<form action="{{ getUrl('') }}" method="post" data-ask="{{ lang('commerce.mk_ask_delete') }}" onsubmit="return confirm(this.dataset.ask)">
						<input type="hidden" name="module" value="admin" /><input type="hidden" name="act" value="procCommerceAdminDeleteSeller" />
						<input type="hidden" name="seller_srl" value="{{ $s->seller_srl }}" />
						<input type="text" name="confirm_name" required autocomplete="off" placeholder="{{ $s->shop_name }}" aria-label="{{ lang('commerce.mk_delete_type') }}" />
						<button type="submit" class="rsva-btn rsva-btn-sm rsva-btn-danger">{{ lang('commerce.mk_do_delete') }}</button>
					</form>
					<p class="mk-sub" style="margin:6px 0 0">{{ lang('commerce.mk_delete_type') }}</p>
					@endif
				</div>
			</details>
			@endif
		</div>
		@endforeach
	</div>
	@include('_pagenav', ['pn' => $page_navigation])
	@endif
	<p class="mk-sub" style="margin-top:14px">{{ sprintf(lang('commerce.mk_rate_hint'), $mk_default_text) }}</p>
</div>
@include('_qr')
@if ($mk_is_root && !empty($mk_sellers))
<script>
(function () {
	var box = document.getElementById('mkBulk');
	if (!box) return;
	var dlg = document.getElementById('mkBulkDlg');
	var picks = function () { return Array.prototype.slice.call(document.querySelectorAll('.mk-bulk-pick')); };
	var count = function () { document.getElementById('mkBulkPicked').textContent = picks().filter(function (el) { return el.checked; }).length; };
	picks().forEach(function (el) { el.addEventListener('change', count); });
	document.getElementById('mkBulkAll').addEventListener('click', function () {
		var all = picks().every(function (el) { return el.checked; });
		picks().forEach(function (el) { el.checked = !all; });
		box.querySelector('input[value="picked"]').checked = true;
		count();
	});
	var pending = '';
	var params = function () {
		return {
			bulk_scope: box.querySelector('input[name="mk_bulk_scope"]:checked').value,
			seller_srls: picks().filter(function (el) { return el.checked; }).map(function (el) { return el.value; }).join(','),
			f_status: {!! json_encode($mk_status) !!},
			q: {!! json_encode($mk_q) !!},
			bulk_ship_fee: document.getElementById('mkBulkFee').value,
			bulk_free_over: document.getElementById('mkBulkFree').value
		};
	};
	var cell = function (tr, before, after, same) {
		var td = document.createElement('td');
		if (before === after) { td.textContent = before; } else {
			var s = document.createElement('s'); s.textContent = before;
			var b = document.createElement('b'); b.textContent = after;
			td.appendChild(s); td.appendChild(document.createTextNode(' \u2192 ')); td.appendChild(b);
		}
		tr.appendChild(td);
	};
	document.getElementById('mkBulkPreview').addEventListener('click', function () {
		exec_json('commerce.procCommerceAdminPreviewSellerShip', params(), function (ret) {
			var body = document.getElementById('mkBulkRows');
			body.textContent = '';
			(ret.rows || []).forEach(function (r) {
				var tr = document.createElement('tr');
				if (r.same) tr.className = 'is-same';
				var th = document.createElement('td'); th.textContent = r.shop_name + ' (' + r.status + ')'; tr.appendChild(th);
				cell(tr, r.fee_before, r.fee_after);
				cell(tr, r.free_before, r.free_after);
				body.appendChild(tr);
			});
			document.getElementById('mkBulkSummary').textContent = ret.summary || '';
			pending = ret.seller_srls || '';
			if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', '');
		});
	});
	document.getElementById('mkBulkCancel').addEventListener('click', function () { dlg.close ? dlg.close() : dlg.removeAttribute('open'); });
	document.getElementById('mkBulkApply').addEventListener('click', function () {
		var p = params();
		p.seller_srls = pending;
		this.disabled = true;
		exec_json('commerce.procCommerceAdminBulkSellerShip', p, function (ret) {
			if (ret.message) alert(ret.message);
			location.reload();
		}, function () { document.getElementById('mkBulkApply').disabled = false; });
	});
})();
</script>
@endif
