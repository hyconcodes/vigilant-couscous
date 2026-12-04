@props(['data'])

<div class="lesson">
    {!! \App\Support\Content\MarkdownRenderer::toHtml($data['markdown'] ?? '') !!}
</div>
