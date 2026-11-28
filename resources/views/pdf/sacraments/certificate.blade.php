{{--
    The certificate the parish issues from an entry in its register of
    baptisms, first holy communions or confirmations. A baptismal
    certificate also notes the later sacraments the register records.
--}}
@php
    use App\Enums\Gender;
    use App\Enums\SacramentType;

    $date = fn ($value) => $value?->format('j F Y');
    $place = $record->elsewhere ? ($record->place ?? 'another parish') : $parish->name;
    $child = match ($record->gender) {
        Gender::Male => 'son',
        Gender::Female => 'daughter',
        default => 'child',
    };
    $parents = collect([$record->father_name, $record->mother_name])->filter();
    [$register, $received] = match ($record->type) {
        SacramentType::Baptism => ['baptismal register', 'was baptised'],
        SacramentType::FirstHolyCommunion => ['register of first holy communions', 'received First Holy Communion'],
        SacramentType::Confirmation => ['confirmation register', 'was confirmed'],
    };
    $minister = $record->type === SacramentType::Baptism ? 'Minister of baptism' : 'Minister';
    $sponsors = $record->sponsors->groupBy(fn ($sponsor) => $sponsor->role->label());
    $notationPlace = fn ($entry) => $entry->elsewhere ? ($entry->place ?? 'another parish') : $parish->name;
@endphp

@extends('pdf.layouts.letter')

@section('title', $title)

@section('body')
    <table class="meta">
        <tr>
            <td>{{ $record->registerReference() ? "Register: {$record->registerReference()}" : '' }}</td>
            <td class="right">Issued {{ $date(now($parish->timezone)) }}</td>
        </tr>
    </table>

    <h1>{{ $title }}</h1>

    <p>
        This is to certify that, according to the {{ $register }} of {{ $parish->name }},
        {{ $record->person_name }} {{ $received }} on {{ $date($record->received_on) }}
        at {{ $place }}.
    </p>

    <table class="details">
        <tr>
            <th>Name</th>
            <td>{{ $record->person_name }}</td>
        </tr>
        @if ($record->detail('confirmation_name'))
            <tr>
                <th>Confirmation name</th>
                <td>{{ $record->detail('confirmation_name') }}</td>
            </tr>
        @endif
        @if ($record->date_of_birth)
            <tr>
                <th>Date of birth</th>
                <td>{{ $date($record->date_of_birth) }}</td>
            </tr>
        @endif
        @if ($parents->isNotEmpty())
            <tr>
                <th>Parents</th>
                <td>{{ ucfirst($child) }} of {{ $parents->implode(' and ') }}</td>
            </tr>
        @endif
        <tr>
            <th>Date</th>
            <td>{{ $date($record->received_on) }}</td>
        </tr>
        <tr>
            <th>Place</th>
            <td>{{ $place }}</td>
        </tr>
        @if ($record->minister)
            <tr>
                <th>{{ $minister }}</th>
                <td>{{ $record->minister }}</td>
            </tr>
        @endif
        @foreach ($sponsors as $role => $people)
            <tr>
                <th>{{ $people->count() > 1 ? Str::plural($role) : $role }}</th>
                <td>{{ $people->pluck('name')->join(', ', ' and ') }}</td>
            </tr>
        @endforeach
    </table>

    @if ($notations->isNotEmpty())
        <h2>Notations</h2>
        <table class="details">
            @foreach ($notations as $entry)
                <tr>
                    <th>{{ $entry->type->label() }}</th>
                    <td>
                        {{ $date($entry->received_on) }}, {{ $notationPlace($entry) }}
                        @if ($entry->type === SacramentType::Matrimony && $entry->spouse_name)
                            <br>to {{ $entry->spouse_name }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    @endif

    <p>Given under my hand and the seal of the parish on {{ $date(now($parish->timezone)) }}.</p>
@endsection
