{{-- Shared script for Superadmin > Frontend Pages create/edit (this partial was missing from the module). --}}
<script type="text/javascript">
    $(document).ready(function() {
        // rich text editor for the page content, same editor the product form uses
        if (typeof tinymce !== 'undefined' && $('textarea#content').length) {
            tinymce.init({
                selector: 'textarea#content',
                height: 400
            });
        }

        // slug follows the title until the slug is edited by hand
        var $title = $('#add_page_form input[name="title"]');
        var $slug = $('#add_page_form input[name="slug"]');
        var slugTouched = $.trim($slug.val()) !== '';

        var toSlug = function(text) {
            return text.toString().toLowerCase().trim()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-')
                .replace(/^-|-$/g, '');
        };

        $slug.on('input', function() {
            slugTouched = $.trim($(this).val()) !== '';
        });
        $title.on('input', function() {
            if (!slugTouched) {
                $slug.val(toSlug($(this).val()));
            }
        });

        // make sure the editor content is posted
        $('#add_page_form').on('submit', function() {
            if (typeof tinymce !== 'undefined') {
                tinymce.triggerSave();
            }
        });
    });
</script>
