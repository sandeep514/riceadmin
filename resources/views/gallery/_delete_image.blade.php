@if(($galleryImageCount ?? 0) <= 1)
    <span class="gallery-delete-tip" title="One image is required" data-toggle="tooltip" data-placement="top" style="display:inline-block; cursor:not-allowed;">
        <button type="button" class="btn btn-danger btn-sm" disabled style="pointer-events:none;">Delete</button>
    </span>
@else
    <button type="submit" form="delete-gallery-image" name="column" value="{{ $column }}" class="btn btn-danger btn-sm" onclick="return confirm('Delete this image?')">Delete</button>
@endif
