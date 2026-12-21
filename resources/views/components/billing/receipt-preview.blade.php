{{-- `document` is a PatientBillingDocument (or an array with id, document_number, kind, status, snapshot) of a receipt kind. Printing goes through the official route so numbering and print audit stay server-side. --}}
@props(['document', 'operate' => false])
@php($snapshot = $document['snapshot'])
<div data-receipt-preview {{ $attributes->class(['space-y-3']) }}>
    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Pratinjau — bukan dokumen resmi</p>
    @if($document['status'] !== 'ISSUED')<p class="rounded-xl bg-red-50 p-3 text-sm text-red-800">Dokumen historis telah dikoreksi. Hubungi klinik untuk catatan koreksi yang berlaku.</p>@endif
    <x-billing.receipt
        :clinic="$snapshot['clinic']"
        :number="$document['document_number']"
        :bill-number="$snapshot['bill_number']"
        :patient="$snapshot['patient']['name']"
        :amount-minor="$snapshot['amount_minor']"
        :method="$snapshot['method']"
        :occurred-at="$snapshot['occurred_at']"
        :timezone="$snapshot['timezone']"
        :kind="$document['kind']"
    />
    <form class="space-y-3" method="POST" action="{{ route('patient-billing.documents.print', $document['id']) }}" target="_blank">
        @csrf
        @if($operate)<label class="flex gap-2"><input type="checkbox" name="recipient_identity_verified" value="1" required>Identitas penerima telah diverifikasi sebelum penyerahan</label>@endif
        <button class="clinic-button-secondary" type="submit">Cetak bukti ini</button>
    </form>
</div>
