<?php

declare(strict_types=1);

namespace App\Http\Controllers\Subscribers;

use App\Services\Subscribers\ImportResult;
use App\Services\Subscribers\ImportSubscriberService;
use Box\Spout\Common\Exception\IOException;
use Box\Spout\Common\Exception\UnsupportedTypeException;
use Box\Spout\Reader\Exception\ReaderNotOpenedException;
use Exception;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Rap2hpoutre\FastExcel\FastExcel;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Http\Controllers\Controller;
use Sendportal\Base\Http\Requests\SubscribersImportRequest;
use Sendportal\Base\Repositories\TagTenantRepository;

class SubscribersImportController extends Controller
{
    public function __construct(
        protected ImportSubscriberService $subscriberService,
    ) {
    }

    /**
     * @throws Exception
     */
    public function show(TagTenantRepository $tagRepo): ViewContract
    {
        $tags = $tagRepo->pluck(Sendportal::currentWorkspaceId(), 'name', 'id');

        return view('sendportal::subscribers.import', compact('tags'));
    }

    /**
     * @throws IOException
     * @throws UnsupportedTypeException
     * @throws ReaderNotOpenedException
     */
    public function store(SubscribersImportRequest $request): RedirectResponse
    {
        if (! $request->file('file')->isValid()) {
            return redirect()->route('sendportal.subscribers.index')
                ->with('errors', __('The uploaded file is not valid'));
        }

        $filename = Str::random(16) . '.csv';
        $path = $request->file('file')->storeAs('imports', $filename, 'local');

        $errors = $this->validateCsvContents(Storage::disk('local')->path($path));

        if (count($errors->getBags())) {
            Storage::disk('local')->delete($path);

            return redirect()->back()
                ->withInput()
                ->with('error', __('The provided file contains errors'))
                ->with('errors', $errors);
        }

        $counter = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
        ];

        (new FastExcel())->import(Storage::disk('local')->path($path), function (array $line) use ($request, &$counter) {
            $data = Arr::only($line, ['id', 'email', 'first_name', 'last_name']);
            $data['tags'] = $request->get('tags') ?? [];

            $result = $this->subscriberService->import(Sendportal::currentWorkspaceId(), $data);

            match ($result->status) {
                ImportResult::CREATED => $counter['created']++,
                ImportResult::UPDATED => $counter['updated']++,
                ImportResult::SKIPPED => $counter['skipped']++,
            };
        });

        Storage::disk('local')->delete($path);

        $total = $counter['created'] + $counter['updated'] + $counter['skipped'];

        return redirect()->route('sendportal.subscribers.index')
            ->with('success', __('Imported :created subscriber(s), updated :updated subscriber(s), skipped :skipped suppressed subscriber(s) out of :total', [
                'created' => $counter['created'],
                'updated' => $counter['updated'],
                'skipped' => $counter['skipped'],
                'total' => $total,
            ]));
    }

    /**
     * @throws IOException
     * @throws ReaderNotOpenedException
     * @throws UnsupportedTypeException
     */
    protected function validateCsvContents(string $path): ViewErrorBag
    {
        $errors = new ViewErrorBag();
        $row = 1;

        (new FastExcel())->import($path, function (array $line) use ($errors, &$row) {
            $data = Arr::only($line, ['id', 'email', 'first_name', 'last_name']);

            try {
                $this->validateData($data);
            } catch (ValidationException $e) {
                $errors->put('Row ' . $row, $e->validator->errors());
            }

            $row++;
        });

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    protected function validateData(array $data): void
    {
        $validator = Validator::make($data, [
            'id' => 'integer',
            'email' => 'required|email:filter',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }
}
