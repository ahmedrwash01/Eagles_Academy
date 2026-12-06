@if ($errors->has('conflict'))
  <x-ui::alert variant="danger" class="mb-6">
    <ul class="list-disc space-y-1 ps-5">
      @foreach ($errors->get('conflict') as $message)
        <li>{{ $message }}</li>
      @endforeach
    </ul>
  </x-ui::alert>
@endif
