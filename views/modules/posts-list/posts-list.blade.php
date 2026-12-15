@if (empty($hideTitle) && !empty($postTitle))
    @typography([
        'id' => 'mod-posts-list-' . $ID . '-label',
        'element' => 'h2',
        'variant' => 'h2',
        'classList' => ['module-title', 'u-margin__bottom--4']
    ])
        {!! $postTitle !!}
    @endtypography
@endif

{!! $postsListHtml !!}
