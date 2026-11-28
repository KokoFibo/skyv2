<?php

namespace App\Http\Controllers;

use App\Mail\DocumentMail;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Sequence;
use App\Services\PdfService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

/**
 * Shared behaviour for invoices, quotations and contracts
 * (header + line items, numbering, status, PDF, email).
 */
abstract class DocumentController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    /** invoice | quotation | contract */
    abstract protected function type(): string;

    abstract protected function dateField(): string;

    abstract protected function statuses(): array;

    abstract protected function initialStatus(): string;

    abstract protected function headerRules(): array;

    protected function extraList(Model $d): array { return []; }
    protected function extraDetail(Model $d): array { return []; }
    protected function extraForm(?Model $d): array { return []; }
    protected function formProps(?Model $d): array { return []; }

    // ---------------------------------------------------------------- helpers

    private function plural(): string
    {
        return $this->type().'s';
    }

    private function query()
    {
        return ($this->modelClass())::query();
    }

    private function find(int|string $id): Model
    {
        return $this->query()->with(['customer', 'items'])->findOrFail($id);
    }

    protected function rules(): array
    {
        return array_merge($this->headerRules(), [
            'items' => ['required', 'array', 'min:1'],
            'items.*.package' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:20000'],
            'items.*.price' => ['required', 'integer', 'min:0'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:9999'],
        ]);
    }

    protected function headerFields(): array
    {
        return array_values(array_filter(array_keys($this->headerRules()), fn ($k) => $k !== 'file'));
    }

    private function customerArray(Customer $c): array
    {
        return [
            'id' => $c->id,
            'full_name' => $c->full_name,
            'name' => $c->name,
            'company' => $c->company,
            'address' => $c->address,
            'email' => $c->email,
            'mobile' => $c->mobile,
            'job_title' => $c->job_title,
        ];
    }

    private function itemsArray(Model $d): array
    {
        return $d->items->map(fn ($i) => [
            'package' => $i->package,
            'description' => $i->description,
            'price' => (int) $i->price,
            'qty' => (int) $i->qty,
        ])->values()->all();
    }

    private function syncItems(Model $doc, array $items): void
    {
        $doc->items()->delete();
        foreach (array_values($items) as $position => $item) {
            $doc->items()->create([
                'position' => $position,
                'package' => $item['package'],
                'description' => $item['description'] ?? null,
                'price' => (int) $item['price'],
                'qty' => (int) $item['qty'],
            ]);
        }
    }

    private function filename(Model $doc): string
    {
        return $this->type().'_'.str_replace('/', '-', $doc->display_number).'.pdf';
    }

    // ---------------------------------------------------------------- actions

    public function index()
    {
        $documents = $this->query()->with(['customer', 'items'])
            ->orderByDesc($this->dateField())->orderByDesc('number')->get()
            ->map(fn ($d) => array_merge([
                'id' => $d->id,
                'number' => $d->display_number,
                'customer' => $d->customer->name,
                'company' => $d->customer->company,
                'date' => $d->{$this->dateField()}->format('Y-m-d'),
                'status' => $d->status,
                'total' => $this->type() === 'contract' ? $d->subtotal : $d->total,
            ], $this->extraList($d)));

        return Inertia::render('Documents/Index', [
            'type' => $this->type(),
            'documents' => $documents,
            'statuses' => $this->statuses(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Documents/Form', array_merge([
            'type' => $this->type(),
            'document' => null,
            'customers' => Customer::where('is_active', true)->orderBy('name')->get()
                ->map(fn ($c) => ['id' => $c->id, 'label' => $c->full_name.($c->company ? ' — '.$c->company : '')]),
            'packages' => Package::orderBy('name')->get(['id', 'name', 'price', 'description']),
        ], $this->formProps(null)));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $doc = DB::transaction(function () use ($data, $request) {
            $floor = (int) ($this->modelClass()::withTrashed()->max('number') ?? 0);

            $doc = $this->query()->create(array_merge(
                collect($data)->only($this->headerFields())->all(),
                ['number' => Sequence::next($this->type(), $floor), 'status' => $this->initialStatus()],
                $this->beforeCreate($request),
            ));
            $this->syncItems($doc, $data['items']);

            return $doc;
        });

        return redirect()->route($this->plural().'.show', $doc->id)
            ->with('success', ucfirst($this->type()).' '.$doc->display_number.' created.');
    }

    protected function beforeCreate(Request $request): array { return []; }
    protected function beforeUpdate(Request $request, Model $doc): array { return []; }

    public function show(int|string $id)
    {
        $d = $this->find($id);

        return Inertia::render('Documents/Show', [
            'type' => $this->type(),
            'statuses' => $this->statuses(),
            'document' => array_merge([
                'id' => $d->id,
                'number' => $d->display_number,
                'status' => $d->status,
                'date' => $d->{$this->dateField()}->format('Y-m-d'),
                'customer' => $this->customerArray($d->customer),
                'items' => $this->itemsArray($d),
                'subtotal' => $d->subtotal,
                'tax' => (float) ($d->tax ?? 0),
                'discount' => (int) ($d->discount ?? 0),
                'total' => $this->type() === 'contract' ? $d->subtotal : $d->total,
                'notes' => $d->notes,
                'emailed_at' => $d->emailed_at?->format('d M Y H:i'),
            ], $this->extraDetail($d)),
        ]);
    }

    public function edit(int|string $id)
    {
        $d = $this->find($id);

        return Inertia::render('Documents/Form', array_merge([
            'type' => $this->type(),
            'document' => array_merge([
                'id' => $d->id,
                'number' => $d->display_number,
                'customer_id' => $d->customer_id,
                $this->dateField() => $d->{$this->dateField()}->format('Y-m-d'),
                'tax' => (float) ($d->tax ?? 0),
                'discount' => (int) ($d->discount ?? 0),
                'notes' => $d->notes,
                'items' => $this->itemsArray($d),
            ], $this->extraForm($d)),
            'customers' => Customer::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $d->customer_id))
                ->orderBy('name')->get()
                ->map(fn ($c) => ['id' => $c->id, 'label' => $c->full_name.($c->company ? ' — '.$c->company : '')]),
            'packages' => Package::orderBy('name')->get(['id', 'name', 'price', 'description']),
        ], $this->formProps($d)));
    }

    public function update(Request $request, int|string $id)
    {
        $doc = $this->find($id);
        $data = $request->validate($this->rules());

        DB::transaction(function () use ($doc, $data, $request) {
            $doc->update(array_merge(
                collect($data)->only($this->headerFields())->all(),
                $this->beforeUpdate($request, $doc),
            ));
            $this->syncItems($doc, $data['items']);
        });

        return redirect()->route($this->plural().'.show', $doc->id)
            ->with('success', ucfirst($this->type()).' updated.');
    }

    public function destroy(int|string $id)
    {
        $doc = $this->find($id);
        $number = $doc->display_number;
        $doc->delete();

        return redirect()->route($this->plural().'.index')
            ->with('success', ucfirst($this->type())." $number deleted.");
    }

    public function status(Request $request, int|string $id)
    {
        $doc = $this->find($id);
        $data = $request->validate(['status' => ['required', 'in:'.implode(',', $this->statuses())]]);

        $doc->update(array_merge(['status' => $data['status']], $this->statusDates($doc, $data['status'])));

        return back()->with('success', 'Status changed to '.$data['status'].'.');
    }

    protected function statusDates(Model $doc, string $status): array { return []; }

    public function pdf(Request $request, int|string $id)
    {
        $doc = $this->find($id);

        try {
            $bytes = app(PdfService::class)->render($this->type(), $doc, $request->boolean('signature', true));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The PDF could not be generated. Check the Chrome/Node settings in your .env file.');
        }

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$this->filename($doc).'"',
        ]);
    }

    public function email(Request $request, int|string $id)
    {
        $doc = $this->find($id);
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'signature' => ['boolean'],
        ]);

        try {
            $pdf = app(PdfService::class)->render($this->type(), $doc, (bool) ($data['signature'] ?? true));

            $mail = Mail::to($doc->customer->email);
            if ($cc = config('company.cc')) {
                $mail->cc($cc);
            }
            $mail->send(new DocumentMail($this->type(), $doc, $pdf, $data['note'] ?? null));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The email could not be sent: '.str($e->getMessage())->limit(160));
        }

        $update = ['emailed_at' => now()];
        if ($doc->status === 'Draft') {
            $update['status'] = 'Emailed';
        }
        $doc->update($update);

        return back()->with('success', ucfirst($this->type()).' sent to '.$doc->customer->email.'.');
    }
}
