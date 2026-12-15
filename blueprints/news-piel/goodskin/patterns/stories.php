<?php
/**
 * Title: Story grid
 * Slug: piel/stories
 * Inserter: no
 */
?>
<!-- wp:query {"queryId":3,"query":{"inherit":true},"className":"stories"} -->
<div class="wp-block-query stories">
	<!-- wp:post-template -->
		<!-- wp:post-featured-image {"sizeSlug":"large"} /-->
		<!-- wp:post-terms {"term":"category","separator":" · "} /-->
		<!-- wp:post-title {"level":2,"isLink":true,"fontSize":"large"} /-->
		<!-- wp:post-date /-->
	<!-- /wp:post-template -->
	<!-- wp:query-pagination {"layout":{"type":"flex","justifyContent":"space-between"}} -->
		<!-- wp:query-pagination-previous {"label":"Newer stories"} /-->
		<!-- wp:query-pagination-numbers /-->
		<!-- wp:query-pagination-next {"label":"Older stories"} /-->
	<!-- /wp:query-pagination -->
	<!-- wp:query-no-results -->
		<!-- wp:paragraph -->
		<p>No stories found. Try a different topic or search term.</p>
		<!-- /wp:paragraph -->
	<!-- /wp:query-no-results -->
</div>
<!-- /wp:query -->
