
<div class="card-body">
    <div class="row">

        <div class="col">
            <div class="mb-3">
                {!! Form::label('outlet_name', 'Outlet Name *', array('class' => 'form-label')) !!}
                {!! Form::text('outlet_name',null,['class'=>'form-control', 'id' => 'name','placeholder'=>'Outlet Name' ,'required' ]) !!}
                @error('outlet_name')
                <div class="invalid-feedback2"> {{ $message }}</div>
            @enderror

            </div>
        </div>
    </div>

    <div class="row">
        <div class="col">
            <div class="mb-3">
                {!! Form::label('mobile', 'Phone *', array('class' => 'form-label')) !!}
                {!! Form::number('mobile',null,['class'=>'form-control', 'placeholder'=>'Ex: 01712345678','required' ]) !!}
                @error('mobile')
                <div class="invalid-feedback2"> {{ $message }}</div>
            @enderror
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col">
            <div class="mb-3">
                {!! Form::label( 'address', 'Address ' ,array('class' => 'form-label')) !!}
                {!! Form::text('address',null,['class'=>'form-control', 'placeholder'=>'Ex: Enter Address']) !!}

            </div>
        </div>
    </div>
    <div class="row">
        <div class="col">
            <div class="mb-3">
                {!! Form::label( 'details', 'Details ' ,array('class' => 'form-label')) !!}
                {{ Form::textarea('details', null, array('class' => 'form-control','rows' => 3,'placeholder' => 'Enter Supplier Details')) }}

            </div>
        </div>
    </div>

    {{-- Invoice logo: optional, falls back to the logo in Settings --}}
    <div class="row">
        <div class="col">
            <div class="mb-3">
                {!! Form::label('invoice_logo', 'Invoice Logo', ['class' => 'form-label']) !!}
                @php $hasOwnLogo = isset($outlet) && $outlet->invoice_logo; @endphp
                <div class="mb-2">
                    @if ($hasOwnLogo)
                        <img src="{{ asset('uploads/'.$outlet->invoice_logo) }}" alt="Outlet invoice logo" style="max-height: 80px; max-width: 240px;">
                        <div class="form-check mt-2">
                            {{ Form::checkbox('remove_invoice_logo', 1, false, ['class' => 'form-check-input', 'id' => 'remove_invoice_logo']) }}
                            {{ Form::label('remove_invoice_logo', 'Remove this logo and use the default logo', ['class' => 'form-check-label']) }}
                        </div>
                    @elseif (!empty($app_setting->logo))
                        <img src="{{ asset('uploads/'.$app_setting->logo) }}" alt="Default logo" style="max-height: 80px; max-width: 240px; opacity: .6;">
                        <small class="d-block text-muted">Using the default logo from Settings.</small>
                    @endif
                </div>
                {!! Form::file('invoice_logo', ['class' => 'form-control', 'accept' => 'image/png,image/jpeg,image/gif']) !!}
                <small class="text-muted">Optional. Printed on this outlet's invoices instead of the default logo. PNG, JPG or GIF, up to 2 MB.</small>
                @error('invoice_logo')
                <div class="invalid-feedback2"> {{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col">
            <div class="mb-3">
                {!! Form::label('is_active_courier_gateway', 'Courier Gateway Status', ['class' => 'form-label']) !!}
                <div class="form-check">
                    {{ Form::radio('is_active_courier_gateway',1,null, ['class' => 'form-check-input', 'id' => 'active']) }}
                    {{ Form::label('active', 'Active', ['class' => 'form-check-label']) }}
                </div>
                <div class="form-check">
                    {{ Form::radio('is_active_courier_gateway',0,null, ['class' => 'form-check-input', 'id' => 'inactive']) }}
                    {{ Form::label('inactive', 'Inactive', ['class' => 'form-check-label']) }}
                </div>
            </div>
        </div>
    </div>

    {{-- Pathao: optional, falls back to the default Pathao account and store --}}
    <div class="row">
        <div class="col">
            <div class="mb-3">
                {!! Form::label('use_own_pathao', 'Pathao Delivery Settings', ['class' => 'form-label']) !!}
                <div class="form-check">
                    {{ Form::radio('use_own_pathao', 0, true, ['class' => 'form-check-input js-pathao-mode', 'id' => 'pathao_default']) }}
                    {{ Form::label('pathao_default', 'Use default Pathao settings', ['class' => 'form-check-label']) }}
                </div>
                <div class="form-check">
                    {{ Form::radio('use_own_pathao', 1, false, ['class' => 'form-check-input js-pathao-mode', 'id' => 'pathao_own']) }}
                    {{ Form::label('pathao_own', "Use this outlet's own Pathao settings", ['class' => 'form-check-label']) }}
                </div>
                <small class="text-muted">Applies when the courier gateway is active for this outlet and Pathao is the courier gateway in Settings.</small>
            </div>

            <div id="pathao-own-settings" class="border rounded p-3 mb-3">
                <div class="mb-3">
                    {!! Form::label('pathao_store_id', 'Pathao Store ID *', ['class' => 'form-label']) !!}
                    {!! Form::number('pathao_store_id', null, ['class' => 'form-control', 'placeholder' => 'Ex: 6173', 'min' => 1]) !!}
                    <small class="text-muted">The Pathao store (pickup point) that this outlet's orders are sent from.</small>
                    @error('pathao_store_id')
                    <div class="invalid-feedback2"> {{ $message }}</div>
                    @enderror
                </div>

                <h6 class="mt-3">Merchant Account <small class="text-muted">(optional)</small></h6>
                <p class="text-muted small mb-3">Leave Client ID empty to use the default Pathao account with the store above.</p>

                @php
                    $savedSecret = isset($outlet) && filled($outlet->pathao_client_secret);
                    $savedPassword = isset($outlet) && filled($outlet->pathao_password);
                @endphp
                <div class="row">
                    <div class="col-md-6 mb-3">
                        {!! Form::label('pathao_client_id', 'Client ID', ['class' => 'form-label']) !!}
                        {!! Form::text('pathao_client_id', null, ['class' => 'form-control', 'autocomplete' => 'off']) !!}
                        @error('pathao_client_id')
                        <div class="invalid-feedback2"> {{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        {!! Form::label('pathao_client_secret', 'Client Secret', ['class' => 'form-label']) !!}
                        {!! Form::password('pathao_client_secret', ['class' => 'form-control', 'autocomplete' => 'new-password', 'placeholder' => $savedSecret ? 'Saved. Leave blank to keep it.' : '']) !!}
                        @error('pathao_client_secret')
                        <div class="invalid-feedback2"> {{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        {!! Form::label('pathao_username', 'Username (Email)', ['class' => 'form-label']) !!}
                        {!! Form::text('pathao_username', null, ['class' => 'form-control', 'autocomplete' => 'off']) !!}
                        @error('pathao_username')
                        <div class="invalid-feedback2"> {{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        {!! Form::label('pathao_password', 'Password', ['class' => 'form-label']) !!}
                        {!! Form::password('pathao_password', ['class' => 'form-control', 'autocomplete' => 'new-password', 'placeholder' => $savedPassword ? 'Saved. Leave blank to keep it.' : '']) !!}
                        @error('pathao_password')
                        <div class="invalid-feedback2"> {{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
    (function () {
        var panel = document.getElementById('pathao-own-settings');
        var radios = document.querySelectorAll('.js-pathao-mode');
        function sync() {
            var own = document.getElementById('pathao_own').checked;
            panel.style.display = own ? '' : 'none';
        }
        radios.forEach(function (r) { r.addEventListener('change', sync); });
        sync();
    })();
</script>
@endpush
