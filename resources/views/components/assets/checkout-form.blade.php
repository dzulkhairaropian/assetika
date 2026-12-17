@props(['users', 'action'])
@php
    $userMeta = $users->mapWithKeys(fn ($user) => [
        $user->id => [
            'department_id' => (string) $user->department_id,
            'location_id' => (string) $user->location_id,
        ],
    ]);
@endphp

<form action="{{ $action }}" method="POST" class="asset-form" {{ $attributes }}
      x-data="{
          recipients: @js($userMeta),
          applyRecipient({ name, id }) {
              if (name !== 'checked_out_to_user_id') return;
              const recipient = this.recipients[id];
              if (!recipient) return;
              for (const [field, value] of Object.entries(recipient)) {
                  if (value) this.$dispatch('set-selected-id', { name: field, id: value });
              }
          }
      }"
      @select-changed="applyRecipient($event.detail)">
    @csrf
    {{ $slot }}
</form>
