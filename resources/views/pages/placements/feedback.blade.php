@if(session('success'))
    <x-ui.alert variant="success" :message="session('success')" />
@endif
@if(session('error'))
    <x-ui.alert variant="error" :message="session('error')" />
@endif
@if($errors->any())
    <x-ui.alert variant="error" :message="$errors->first()" />
@endif
