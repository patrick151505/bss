{{-- Masterlist of beneficiaries with the filters of the list page. --}}
@include('education._print', [
    'docTitle'     => 'Education Assistance — Masterlist of Beneficiaries',
    'subtitle'     => $filters ?: 'All programs and zones',
    'showProgram'  => true,
    'signature'    => false,
    'amountEach'   => null,
])
