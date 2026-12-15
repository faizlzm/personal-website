# Faiz Studio — Admin user guide

## Start
Open `/admin` and log in with your own active administrator account. Dashboard summarizes the existing records, publication overview and content checklist. Website preview opens the public website, not a draft preview. Use Activity log to review recorded changes.

## Profile and appearance
Personal content → Profile contains Identity, Home, About and Contact tabs. Edit text and save; public text updates immediately. Profile statistics and social links are managed independently. For a profile photo, upload an image in Media library, choose it in Profile, then set photo position X/Y (50 = centered). This can be done later.

Configuration → Site settings controls website name, text/logo assets, favicon, footer, SEO and theme/motion options. Changes update public output on save. Sections controls order, headings, visibility and navigation labels. Home remains first and visible. Hiding a section and hiding its navigation entry are distinct operations. Hiding Home's Projects section does not remove the catalogue.

## Publish portfolio content
In Project categories, prepare and publish the relevant category first. In Technologies, publish the technology category before publishing a technology. In Projects, create a draft, fill in title and description, add the category and cover or gallery, then complete case-study fields and optional links. Use a valid public URL and verify the work is safe to show. Save the draft; publish from the table when ready. Featured projects can appear on Home, up to six published items. All published projects can appear in the catalogue. Published edits take effect immediately; unpublish first to edit privately. Move to trash is a soft-delete action, not permanent file removal. Do not publish projects or credentials that contain unredacted confidential data.

Experiences, Affiliations, Education, Achievements and Certifications follow their own validation requirements. Attach actual evidence or documents when required; do not invent missing content. Review the public site after changes.

## Media and CV
Media library accepts JPEG, PNG and WebP up to 5 MB and PDF up to 10 MB (additional image dimension checks apply). Upload once, supply useful alternative text, and select media in the relevant editor. Uploaded assets remain private until referenced by public content; admin media preview requires an active admin. A file shared with other published content can remain publicly accessible after one record is unpublished. References from drafts and soft-deleted items can prevent media deletion. Do not reuse a private CV as public evidence.

For a CV: upload PDF → Resume / CV → New CV version → choose PDF and version → activate the intended version. Only the active version is available at `/cv/download`. Deactivation disables download; the website shows the unavailable CTA when no valid active PDF exists. Keep real CV and profile photo for later if desired.

## Verification
Check the public homepage, catalogue, details and download as an incognito visitor. Verify SEO title/description and color contrast after changing settings. If a publication is rejected, resolve the validation message rather than writing directly to the database. Use backup/restore procedures from the deployment documentation; do not use `migrate:fresh` or reseed an existing remote database. Never share `.env`, passwords or unredacted private storage files.
