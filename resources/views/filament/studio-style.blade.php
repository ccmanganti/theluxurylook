<meta name="tll-cms-release" content="{{ \App\Support\StudioRelease::VERSION }}">
<script src="{{ \App\Support\SiteAssets::url('studio-gallery.js') }}"></script>
<style id="tll-studio-compact-style">
/* Studio panel only; retain native Filament keyboard and form controls. */
.fi-body{--tll-ink:#242d27;--tll-muted:#6c746e;--tll-line:#e4e2dc;--tll-paper:#fff;--tll-soft:#f6f5f1;--tll-accent:#62513b;--tll-accent-bg:#eae4d8}
.dark .fi-body,.fi-body.dark{--tll-ink:#e9e8e2;--tll-muted:#b2b8af;--tll-line:#41463f;--tll-paper:#242a25;--tll-soft:#1c211d;--tll-accent:#e3d1b3;--tll-accent-bg:#453e32}
.fi-body .fi-main{max-width:94rem}
.fi-body .fi-sc-section-header{padding:1rem 1.1rem}
.fi-body .fi-sc-section-content{padding:1rem 1.1rem}
.fi-body .fi-sc-section-header-heading{font-size:.95rem;font-weight:650}
.fi-body .fi-sc-section-header-description{font-size:.78rem;line-height:1.45}
.fi-body .fi-sc-tabs{max-width:100%;min-width:0}
.fi-body .fi-sc-tabs-header{overflow-x:auto;scrollbar-width:thin}
.fi-body .fi-sc-tabs-tab{white-space:nowrap}
.tll-release-label{display:block;font-size:.7rem;color:var(--tll-muted);margin-top:.4rem;letter-spacing:.015em}
.fi-body .fi-header{gap:.75rem}
.fi-body .fi-header-heading{font-size:clamp(1.35rem,2.3vw,1.85rem);line-height:1.25;letter-spacing:-.025em}
.fi-body .fi-header-subheading{font-size:.84rem;line-height:1.5}
.fi-body .fi-page-header-main-ctn{gap:1.15rem}
.fi-body .fi-section-header{padding:1rem 1.1rem;gap:.6rem}
.fi-body .fi-section-header-heading{font-size:.95rem;font-weight:650}
.fi-body .fi-section-header-description{font-size:.78rem;line-height:1.45}
.fi-body .fi-section-content{padding:1rem 1.1rem}
.fi-body .fi-ta-cell{padding-block:.45rem}
.fi-body .fi-ta-text{font-size:.82rem}
.fi-body .fi-sidebar-item-label{font-size:.84rem}
.fi-body .fi-sidebar-group-label{font-size:.74rem}
.fi-body .fi-sidebar-nav{gap:.85rem}
.fi-body .fi-tabs{max-width:100%;min-width:0}
.fi-body .fi-ta-ctn{max-width:100%}
.fi-body .fi-main-ctn{min-width:0}
.fi-body .tll-gallery-upload .filepond--item{width:calc(20% - .5rem)}
.fi-body .tll-studio-home{color:var(--tll-ink);display:grid;gap:1rem;font-size:.875rem;min-width:0}
.tll-studio-welcome,.tll-studio-counts,.tll-studio-card,.tll-studio-task{border:1px solid var(--tll-line);border-radius:.8rem;background:var(--tll-paper)}
.tll-studio-welcome{display:flex;justify-content:space-between;align-items:center;gap:1.2rem;padding:1.25rem 1.4rem;background:var(--tll-soft)}
.tll-eyebrow{font-size:.66rem;letter-spacing:.13em;color:var(--tll-muted);font-weight:650}
.tll-studio-welcome h2{font-size:clamp(1.3rem,2vw,1.85rem);font-weight:650;letter-spacing:-.03em;margin:.25rem 0}
.tll-studio-welcome p,.tll-studio-task p,.tll-studio-hint{color:var(--tll-muted);line-height:1.55}
.tll-visit-site{white-space:nowrap;border:1px solid var(--tll-line);border-radius:.5rem;padding:.65rem .85rem;color:var(--tll-accent);font-weight:600;background:var(--tll-paper)}
.tll-studio-counts{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));overflow:hidden}
.tll-studio-counts a{display:grid;gap:.2rem;padding:.85rem 1.1rem;border-right:1px solid var(--tll-line);min-width:0}
.tll-studio-counts a:last-child{border-right:0}
.tll-studio-counts strong{font-size:1.4rem;line-height:1.2;font-weight:650;letter-spacing:-.02em}
.tll-studio-counts span{color:var(--tll-muted);font-size:.76rem}
.tll-studio-heading{font-weight:650;font-size:1rem;margin:.1rem 0 -.45rem}
.tll-studio-tasks{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.8rem}
.tll-studio-task{padding:1rem;display:flex;flex-direction:column;align-items:flex-start;gap:.45rem;min-width:0}
.tll-task-icon{width:2.2rem;height:2.2rem;display:grid;place-items:center;border-radius:.5rem;background:var(--tll-accent-bg);color:var(--tll-accent)}
.tll-task-icon svg{width:1.15rem;height:1.15rem}
.tll-studio-task h4{font-weight:650;font-size:1rem}
.tll-studio-task p{font-size:.8rem;flex:1}
.tll-task-links{display:flex;align-items:center;gap:.6rem .9rem;flex-wrap:wrap;margin-top:.5rem;font-size:.8rem;font-weight:600}
.tll-task-links a,.tll-studio-card-head a,.tll-recent-row>a:last-child{color:var(--tll-accent)}
.tll-task-primary{background:var(--tll-accent-bg);border-radius:.4rem;padding:.55rem .7rem}
.tll-studio-bottom{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(0,1fr);gap:.8rem}
.tll-studio-card{padding:.4rem 1rem;min-width:0}
.tll-studio-card-head,.tll-recent-row,.tll-studio-other{display:flex;align-items:center;justify-content:space-between;gap:.9rem;padding:.7rem 0}
.tll-studio-card-head h3{font-size:.95rem;font-weight:650}
.tll-studio-card-head a{font-size:.75rem;white-space:nowrap}
.tll-recent-row,.tll-studio-other{border-top:1px solid var(--tll-line)}
.tll-recent-row>a:first-child{display:grid;gap:.2rem;min-width:0;overflow-wrap:anywhere}
.tll-recent-row strong{font-size:.81rem;font-weight:550}
.tll-recent-row small{font-size:.72rem;color:var(--tll-muted)}
.tll-recent-row>a:last-child{font-size:.75rem;font-weight:600}
.tll-studio-other{font-size:.83rem}
.tll-studio-hint{font-size:.76rem}
.tll-studio-home a{transition:background-color .16s ease,color .16s ease}
.tll-studio-home a:hover{background:var(--tll-soft);text-decoration:underline;text-underline-offset:3px}
.tll-studio-home a:focus-visible{outline:2px solid var(--tll-accent);outline-offset:3px}
@media(max-width:1050px){.fi-body .tll-gallery-upload .filepond--item{width:calc(25% - .5rem)}}
@media(max-width:760px){.tll-studio-welcome{align-items:flex-start;flex-direction:column;padding:1rem}.tll-studio-tasks,.tll-studio-bottom{grid-template-columns:minmax(0,1fr)}.tll-studio-counts{grid-template-columns:repeat(2,minmax(0,1fr))}.tll-studio-counts a:nth-child(2){border-right:0}.tll-studio-counts a:nth-child(-n+2){border-bottom:1px solid var(--tll-line)}.fi-body .fi-section-content,.fi-body .fi-section-header{padding:.8rem}.fi-body .tll-gallery-upload .filepond--item{width:calc(50% - .5rem)}.tll-task-links a,.tll-studio-other,.tll-recent-row>a:last-child{min-height:40px;display:inline-flex;align-items:center}}
@media(prefers-reduced-motion:reduce){.tll-studio-home a{transition:none}}

.tll-fast-gallery{display:grid;gap:1rem;min-width:0;color:var(--tll-ink);font-size:.85rem}
.tll-fast-gallery h2,.tll-fast-gallery h3{font-weight:650;font-size:1rem}
.tll-fast-gallery p,.tll-fast-gallery small{color:var(--tll-muted);line-height:1.5}
.tll-gallery-head,.tll-gallery-pagination,.tll-gallery-link,.tll-photo-meta,.tll-photo-actions{display:flex;align-items:center;justify-content:space-between;gap:.6rem;flex-wrap:wrap}
.tll-gallery-drop,.tll-gallery-cover,.tll-queue{padding:1rem;border:1px solid var(--tll-line);border-radius:.65rem;background:var(--tll-paper)}
.tll-gallery-drop{display:grid;justify-items:start;gap:.4rem;border-style:dashed;background:var(--tll-soft)}
.tll-fast-gallery button{cursor:pointer;min-height:36px;font-weight:600;font-size:.78rem}
.tll-fast-gallery button:disabled{opacity:.48;cursor:not-allowed}
.tll-primary,.tll-secondary{padding:.5rem .8rem;border-radius:.4rem;border:1px solid var(--tll-line);background:var(--tll-paper);color:var(--tll-accent)}
.tll-primary{background:#62513b;color:white;border-color:#62513b}
.tll-gallery-status{font-size:.8rem;min-height:1em;color:var(--tll-accent)}
.tll-photo-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(180px,100%),1fr));gap:.7rem}
.tll-photo-card{min-width:0;overflow:hidden;border:1px solid var(--tll-line);border-radius:.55rem;background:var(--tll-paper)}
.tll-photo-preview{position:relative;aspect-ratio:4/3;display:grid;place-items:center;background:var(--tll-soft);color:var(--tll-muted);font-size:.72rem;overflow:hidden}
.tll-photo-preview img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.tll-photo-preview img[hidden]{display:none}
.tll-photo-meta,.tll-photo-actions,.tll-photo-card details{padding:.5rem .65rem}
.tll-photo-meta a,.tll-cover-preview a{color:var(--tll-accent);text-decoration:underline}
.tll-photo-actions{border-top:1px solid var(--tll-line);gap:.4rem}
.tll-photo-actions button{color:var(--tll-accent);font-size:.72rem}
.tll-photo-actions .tll-remove{color:#b34740}
.tll-photo-card details{border-top:1px solid var(--tll-line);font-size:.74rem}
.tll-fast-gallery summary{cursor:pointer;font-weight:600;padding:.25rem 0}
.tll-fast-gallery label{display:grid;gap:.2rem;margin:.5rem 0}
.tll-fast-gallery input:not([type=file]){width:100%;min-width:0;border:1px solid var(--tll-line);padding:.5rem;border-radius:.35rem;background:var(--tll-paper);color:var(--tll-ink)}
.tll-gallery-link input{flex:1 1 200px}
.tll-cover-preview{display:flex;gap:.6rem;align-items:center;margin:.7rem 0}
.tll-cover-preview img{width:96px;height:72px;object-fit:cover;border-radius:.3rem}
.tll-queue{max-height:250px;overflow:auto}
.tll-queue-row{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;border-top:1px solid var(--tll-line);padding:.4rem 0}
.tll-queue-row>span{flex:1 1 120px;overflow-wrap:anywhere}
@media(max-width:600px){.tll-photo-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem}.tll-photo-actions{display:grid;justify-content:stretch}.tll-fast-gallery button{min-height:42px}}
</style>
