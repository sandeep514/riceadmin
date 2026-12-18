<?php

namespace App\Http\Controllers;

use App\DataTables\GalleryReportDatatable;
use Illuminate\Http\Request;
use App\Gallery;

class GalleryController extends Controller
{
	public function index(GalleryReportDatatable $dataTable)
	{
		$gallery = Gallery::get();
		return View('gallery.index' , compact('gallery'));
		return $dataTable->render('gallery.index');
	}

	public function Create()
	{
		return View('gallery.create');
	}

	public function save(Request $request)
	{

		$request->validate([
			'title' => 'required',
			'desc' => 'required',
			'file' => 'required|mimes:jpg,jpeg,png',
			'file3' => 'nullable|mimes:jpg,jpeg,png',
			'file4' => 'nullable|mimes:jpg,jpeg,png',
			'file5' => 'nullable|mimes:jpg,jpeg,png',
			'video' => 'nullable|file|mimes:mp4,mov,webm,avi,mkv,3gp|max:51200',
			'key' => 'required|array',
			'value' => 'required|array',
			'type' => 'required'
		]);
		$galleryCounter = rand(1111, 9999) . '0001';
		$lastInsertedGallery = Gallery::all()->last();

		if ($lastInsertedGallery != null) {
			$galleryCounter = rand(1111, 9999) . '' . $lastInsertedGallery->id++;
		}
		if ($request->file) {

			$file = $request->file('file');
			$filename = $file->getClientOriginalName();
			$fileextension = $file->getClientOriginalExtension();
			if ($fileextension == "png" ||  $fileextension == "jpg" ||  $fileextension == "JPG" ||  $fileextension == "JPEG" || $fileextension == "jpeg") {

				if ($request->key != null && $request->value != null) {
					if (count($request->key) == count($request->value)) {
						
						$destinationPath = 'uploads/gallery';

						$file->move($destinationPath, $galleryCounter . '_' . $filename);
						if ($request->has('file2')) {
							$file2 = $request->file('file2');
							$filename2 = $file2->getClientOriginalName();

							$fileextension2 = $file2->getClientOriginalExtension();

							if ($fileextension2 == "png" ||  $fileextension == "JPG" ||  $fileextension == "JPEG" || $fileextension2 == "jpg" || $fileextension2 == "jpeg") {
								
								$destinationPath2 = 'uploads/gallery';
								$file2->move($destinationPath2, $galleryCounter . '_' . $filename2);
							} else {
								return back()->withErrors(['error' => "File type not allowed ...! only jpg , jpeg, png is allowed."]);
							}
						} else {
							$filename2 = null;
						}

						$videoName = $this->storeVideo($request, $galleryCounter);
						$extraImages = $this->storeExtraGalleryImages($request, $galleryCounter);
						if ($extraImages === false) {
							return back()->withErrors(['error' => "File type not allowed ...! only jpg , jpeg, png is allowed."]);
						}

						Gallery::create([
							'title' => $request->title,
							'description' => $request->desc,
							'attachment' => $galleryCounter . '_' . $filename,
							'attachment2' => $filename2 ? $galleryCounter . '_' . $filename2 : null,
							'attachment3' => $extraImages['attachment3'],
							'attachment4' => $extraImages['attachment4'],
							'attachment5' => $extraImages['attachment5'],
							'video' => $videoName,
							'spec' => json_encode(array_combine($request->key, $request->value)),
							'status' => 1,
							'type' => $request->type,
							'amount' => 0
						]);

						return redirect()->route('gallery');
					} else {
						return back()->withErrors(['error' => 'field must be same and valid.']);
					}
				} else {
					return back()->withErrors(['error' => 'field must be same and valid.']);
				}
			} else {
				return back()->withErrors(['error' => "File type not allowed ...! only jpg , jpeg, png is allowed."]);
			}
		}
	}

	public function galleryUpdate(Request $request)
	{


		$requestedValue = [];
		$requestedKey = [];
		foreach ($request->value as $k => $v) {
			if ($v != null) {
				$requestedValue[] = $v;
			}
		}
		foreach ($request->key as $k => $v) {
			if ($v != null) {
				$requestedKey[] = $v;
			}
		}

		$request->validate([
			'title' => 'required',
			'desc' => 'required',
			'file' => 'nullable|mimes:jpg,jpeg,png',
			'file2' => 'nullable|mimes:jpg,jpeg,png',
			'file3' => 'nullable|mimes:jpg,jpeg,png',
			'file4' => 'nullable|mimes:jpg,jpeg,png',
			'file5' => 'nullable|mimes:jpg,jpeg,png',
			'video' => 'nullable|file|mimes:mp4,mov,webm,avi,mkv,3gp|max:51200',
			'key' => 'required|array',
			'value' => 'required|array',
			'type' => 'required'
		]);

		$galleryCounter = rand(1111, 9999) . '0001';
		$lastInsertedGallery = Gallery::all()->last();

		if ($lastInsertedGallery != null) {
			$galleryCounter = rand(1111, 9999) . '' . $lastInsertedGallery->id++;
		}

		$request['key'] = $requestedKey;
		$request['value'] = $requestedValue;

		$gallery = Gallery::where('id', $request->id)->update(['title' => $request->title, 'description' => $request->desc, 'spec' => json_encode(array_combine($request->key, $request->value)), 'type' => $request->type, 'amount' => 0]);

		// Optional video: upload replaces existing; "remove" clears it.
		$existing = Gallery::find($request->id);
		if ($existing) {
			if ($request->hasFile('video')) {
				$videoName = $this->storeVideo($request, $galleryCounter);
				$this->deleteVideoFile($existing->video);
				$existing->update(['video' => $videoName]);
			} elseif ($request->boolean('remove_video')) {
				$this->deleteVideoFile($existing->video);
				$existing->update(['video' => null]);
			}
		}

		$imageUpdates = [];
		foreach ([
			'file' => 'attachment',
			'file2' => 'attachment2',
			'file3' => 'attachment3',
			'file4' => 'attachment4',
			'file5' => 'attachment5',
		] as $input => $column) {
			$stored = $this->storeOptionalGalleryImage($request, $input, $galleryCounter);
			if ($stored === false) {
				return back()->withErrors(['error' => "File type not allowed ...! only jpg , jpeg, png is allowed."]);
			}
			if ($stored !== null) {
				if ($existing && ! empty($existing->$column) && $existing->$column !== $stored) {
					$this->deleteGalleryFile($existing->$column);
				}
				$imageUpdates[$column] = $stored;
			}
		}
		if ($imageUpdates) {
			Gallery::where('id', $request->id)->update($imageUpdates);
		}

		return back()->with('message', 'Update successfully');
	}
	public function editGallery($id)
	{
		$gallery = Gallery::where(['id' => $id])->first();
		return view('gallery.edit', compact('gallery'));
	}
	public function deleteGallery($galleryId)
	{
		$gallery = Gallery::find($galleryId);
		if ($gallery) {
			foreach (['attachment', 'attachment2', 'attachment3', 'attachment4', 'attachment5'] as $column) {
				$this->deleteGalleryFile($gallery->$column);
			}
			$this->deleteVideoFile($gallery->video);
			$gallery->delete();
		}
		return back();
	}

	public function deleteGalleryImage(Request $request)
	{
		$column = (string) $request->input('column');
		$optional = ['attachment2', 'attachment3', 'attachment4', 'attachment5'];
		if (! in_array($column, $optional, true)) {
			return back()->withErrors(['error' => 'The first image is required and cannot be deleted.']);
		}

		$gallery = Gallery::find($request->id);
		if (! $gallery || empty($gallery->$column)) {
			return back()->withErrors(['error' => 'Image not found.']);
		}

		$remaining = 0;
		foreach (array_merge(['attachment'], $optional) as $imageColumn) {
			if ($imageColumn !== $column && ! empty($gallery->$imageColumn)) {
				$remaining++;
			}
		}
		if ($remaining < 1) {
			return back()->withErrors(['error' => 'At least one gallery image is required.']);
		}

		$this->deleteGalleryFile($gallery->$column);
		$gallery->update([$column => null]);

		return back()->with('message', 'Image deleted');
	}

	/**
	 * @return array{attachment3: ?string, attachment4: ?string, attachment5: ?string}|false
	 */
	private function storeExtraGalleryImages(Request $request, string $galleryCounter)
	{
		$stored = [];
		foreach (['file3' => 'attachment3', 'file4' => 'attachment4', 'file5' => 'attachment5'] as $input => $column) {
			$image = $this->storeOptionalGalleryImage($request, $input, $galleryCounter);
			if ($image === false) {
				return false;
			}
			$stored[$column] = $image;
		}

		return $stored;
	}

	/**
	 * @return string|null|false stored filename, null when empty, false when the type is not allowed
	 */
	private function storeOptionalGalleryImage(Request $request, string $input, string $galleryCounter)
	{
		if (! $request->hasFile($input)) {
			return null;
		}

		$file = $request->file($input);
		$extension = strtolower((string) $file->getClientOriginalExtension());
		if (! in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
			return false;
		}

		$safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
		$stored = $galleryCounter . '_' . $input . '_' . $safeName;
		$file->move('uploads/gallery', $stored);

		return $stored;
	}

	private function storeVideo(Request $request, $galleryCounter): ?string
	{
		if (! $request->hasFile('video')) {
			return null;
		}

		$video = $request->file('video');
		$name = $galleryCounter . '_video_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $video->getClientOriginalName());
		$video->move('uploads/gallery', $name);

		return $name;
	}

	private function deleteGalleryFile(?string $filename): void
	{
		$filename = basename((string) $filename);
		if ($filename === '' || $filename === '.' || $filename === '..') {
			return;
		}

		$path = 'uploads/gallery/' . $filename;
		if (is_file($path)) {
			@unlink($path);
		}
	}

	private function deleteVideoFile(?string $video): void
	{
		$this->deleteGalleryFile($video);
	}
}
