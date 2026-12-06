{{-- Acknowledgment sheet for a program's release: approved (and released) students with a signature column. --}}
@include('education._print', [
    'docTitle'     => 'Education Assistance — Acknowledgment of Receipt',
    'subtitle'     => collect([$program->name, $program->period(), $zone])->filter()->implode(' · '),
    'showProgram'  => false,
    'signature'    => true,
    'amountEach'   => (float) $program->amount,
])
