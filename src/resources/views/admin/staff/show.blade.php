<x-layout :title="$user->name.'さんの勤怠'">
    <h1>{{ $user->name }}さんの勤怠</h1>
    <x-monthly-table :monthly="$monthly" route="admin.staff.show" :parameters="['user' => $user]" />
    <p class="actions"><a class="button is-small" href="{{ route('admin.staff.csv', ['user' => $user, 'month' => $monthly->month->format('Y-m')]) }}">CSV出力</a></p>
</x-layout>
