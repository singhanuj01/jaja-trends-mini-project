<?php

namespace App\Models;


use Spatie\MediaLibrary\HasMedia;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;


class Promotion extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $table = "promotions";
    protected $fillable = ['name', 'slug', 'type', 'status'];
    protected $casts = [
        'id'     => 'integer',
        'name'   => 'string',
        'slug'   => 'string',
        'type'   => 'integer',
        'status' => 'integer'
    ];


    public function getCoverAttribute(): string
    {
        $media = $this->getMedia('promotion')->last();

        if (!$media) {
            return asset('images/default/promotion/cover.png');
        }

        // VIDEO → fallback cover
        if ($media->mime_type && str_starts_with($media->mime_type, 'video')) {
            return asset('images/default/promotion/cover.png');
        }

        return $media->getUrl('cover');
    }


    public function getPreviewAttribute(): string
    {
        $media = $this->getMedia('promotion')->last();

        if (!$media) {
            return asset('images/default/promotion/preview.png');
        }

        // VIDEO → direct original file
        if ($media->mime_type && str_starts_with($media->mime_type, 'video')) {
            return $media->getFullUrl();
        }

        // 🖼 IMAGE → preview conversion
        return $media->getUrl('preview');
    }


    public function registerMediaConversions(Media $media = null): void
    {
        if ($media && str_starts_with($media->mime_type, 'image')) {
            $this->addMediaConversion('cover')
                ->crop('crop-center', 360, 224)
                ->keepOriginalImageFormat()
                ->sharpen(10);

            $this->addMediaConversion('preview')
                ->width(1126)
                ->height(400)
                ->keepOriginalImageFormat()
                ->sharpen(10);
        }
    }


    public function products(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'promotion_products');
    }

    public function promotionProducts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PromotionProduct::class, 'promotion_id', 'id');
    }
}
