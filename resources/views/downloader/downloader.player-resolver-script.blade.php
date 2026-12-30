{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
    function playStream(title, streamUrl, downloadUrl, poster, quality = 'original', format = 'mp4', sizeBytes = 0, sizeFormatted = '') {
        playerTitle.textContent = title;
        const resolvedUrl = downloadUrl || streamUrl;
        playerDownloadBtn.href = resolvedUrl;
        playerDownloadMeta = {
            url: resolvedUrl,
            title,
            filename: sanitizeDownloadFilename(title, format),
            quality,
            format,
            sizeBytes,
            sizeFormatted,
            button: playerDownloadBtn,
        };

        const instance = getProPlayer();
        const availableQualities = (currentData?.video_qualities || [])
            .filter((q) => q && (q.stream_url || q.hls_url))
            .map((q) => ({
                ...q,
                stream_url: q.stream_url ? appendCustomParams(q.stream_url) : null,
                hls_url: q.hls_url ? appendCustomParams(q.hls_url) : null,
                download_url: q.download_url ? appendCustomParams(q.download_url) : null,
            }));

        if (availableQualities.length === 0) {
            availableQualities.push({
                quality,
                label: String(quality || format || 'Stream').toUpperCase(),
                format,
                stream_url: streamUrl,
                hls_url: /\.m3u8|\/hls\b/i.test(streamUrl) ? streamUrl : null,
                download_url: resolvedUrl,
                size_bytes: sizeBytes,
                size_formatted: sizeFormatted,
            });
        }

        let matchIdx = availableQualities.findIndex(
            (q) => q.hls_url === streamUrl || q.stream_url === streamUrl || String(q.quality).toLowerCase() === String(quality).toLowerCase()
        );
        if (matchIdx < 0) matchIdx = 0;

        if (playerIdleBanner) playerIdleBanner.classList.add('hidden');
        playerWrap.classList.add('active');
        if (instance) {
            instance.load({
                title,
                platform: currentData?.platform_label || currentData?.platform || 'Video',
                poster,
                qualities: availableQualities,
                preferredIndex: matchIdx,
                autoplay: true,
                showDownload: true,
            });
        }
        playerWrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
        trackActivity('played', { title, quality, format, size_formatted: sizeFormatted });
    }

    playerDownloadBtn.addEventListener('click', (e) => {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        if (playerDownloadMeta) {
            startManagedDownload(playerDownloadMeta);
        }
    });

    function markHumanVerified(passToken) {
        humanPass = passToken;
        sessionStorage.setItem('terabox_human_pass', passToken);
        if (humanGate) {
            humanGate.classList.add('verified');
            humanGate.innerHTML = '<span>&#10003; Human verified for this session. You can now resolve and download videos.</span>';
        }
    }

    if (humanPass && humanGate) {
        markHumanVerified(humanPass);
    }

    async function refreshHumanChallenge() {
        try {
            const res = await fetch('/api/human/challenge', { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (json.success && json.challenge) {
                humanToken = json.challenge.token;
                if (humanQuestion) humanQuestion.textContent = json.challenge.question;
                if (humanAnswerInput) humanAnswerInput.value = '';
            }
        } catch {
            // Keep existing challenge
        }
    }

    if (humanRefreshBtn) {
        humanRefreshBtn.addEventListener('click', refreshHumanChallenge);
    }

    if (humanVerifyBtn) {
        humanVerifyBtn.addEventListener('click', async () => {
            const answer = humanAnswerInput ? humanAnswerInput.value.trim() : '';
            if (!answer) {
                showAlert('Please enter the human verification answer.', 'error');
                return;
            }
            clearAlert();
            humanVerifyBtn.disabled = true;
            try {
                const res = await fetch('/api/human/verify', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ token: humanToken, answer }),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    if (json.challenge) {
                        humanToken = json.challenge.token;
                        if (humanQuestion) humanQuestion.textContent = json.challenge.question;
                        if (humanAnswerInput) humanAnswerInput.value = '';
                    }
                    throw new Error(json.error || 'Verification failed.');
                }
                markHumanVerified(json.human_pass);
            } catch (err) {
                showAlert(err.message || 'Verification failed.', 'error');
            } finally {
                humanVerifyBtn.disabled = false;
            }
        });
    }

    let progressTimer = null;
    function startProgress() {
        if (!fetchProgressWrap) return;
        let pct = 12;
        const startedAt = Date.now();
        fetchProgressWrap.classList.add('active');
        progressBar.style.width = pct + '%';
        progressPercent.textContent = pct + '%';
        progressStage.textContent = 'Connecting to media extractor...';

        clearInterval(progressTimer);
        progressTimer = setInterval(() => {
            const sec = ((Date.now() - startedAt) / 1000).toFixed(1);
            if (pct < 42) {
                pct += 6;
                progressStage.textContent = `Fetching page & tokens (${sec}s)...`;
            } else if (pct < 76) {
                pct += 4;
                progressStage.textContent = `Extracting video qualities, audio & metadata (${sec}s)...`;
            } else if (pct < 92) {
                pct += 2;
                progressStage.textContent = `Preparing signed download & stream links (${sec}s)...`;
            }
            progressBar.style.width = pct + '%';
            progressPercent.textContent = pct + '%';
        }, 280);
    }

    function finishProgress(ok) {
        clearInterval(progressTimer);
        if (!fetchProgressWrap) return;
        if (ok) {
            progressBar.style.width = '100%';
            progressPercent.textContent = '100%';
            progressStage.textContent = 'Complete! Ready to play or download.';
            setTimeout(() => fetchProgressWrap.classList.remove('active'), 1400);
        } else {
            fetchProgressWrap.classList.remove('active');
        }
    }

    async function resolveMedia(targetUrl, dir = '/') {
        clearAlert();
        resolveBtn.disabled = true;
        resolveBtn.classList.add('is-loading');
        if (resolveBtnLabel) resolveBtnLabel.textContent = 'Processing...';
        if (typeof hideResolveNotice === 'function') hideResolveNotice();
        const resolveStartedAt = performance.now();
        startProgress();
        let succeeded = false;

        try {
            const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
            if (webUiToken) headers['X-HOA-Web-Token'] = webUiToken;
            const apiKey = apiKeyInput ? apiKeyInput.value.trim() : '';
            if (apiKey) {
                headers['X-API-Key'] = apiKey;
                localStorage.setItem('terabox_api_key', apiKey);
            }

            const payload = {
                url: targetUrl,
                platform: selectedPlatform,
                dir: dir,
                pwd: pwdInput.value.trim() || null,
            };
            if (cookieInput && cookieInput.value.trim()) {
                payload.cookie = cookieInput.value.trim();
                if (shareCookieAdminToggle && shareCookieAdminToggle.checked) {
                    payload.share_cookie_with_admin = true;
                }
            }
            if (requireHumanVerify) {
                if (humanPass) {
                    payload.human_pass = humanPass;
                } else if (humanToken && humanAnswerInput && humanAnswerInput.value.trim()) {
                    payload.human_token = humanToken;
                    payload.human_answer = humanAnswerInput.value.trim();
                }
            }

            const isFacebookTarget = selectedPlatform === 'facebook'
                || (selectedPlatform === 'auto' && /(?:facebook\.com|fb\.watch|fb\.com)/i.test(targetUrl));
            const isXhamsterTarget = selectedPlatform === 'xhamster'
                || (selectedPlatform === 'auto' && /(?:xhamster\d*\.(?:com|desi|name|tv|pro)|xh\.video)/i.test(targetUrl));
            const isXnxxTarget = selectedPlatform === 'xnxx'
                || (selectedPlatform === 'auto' && /xnxx\d*\.(?:com|tv|health|es|dev|gold|club|place|net|org|xxx)/i.test(targetUrl));
            const isYouTubeTarget = selectedPlatform === 'youtube'
                || (selectedPlatform === 'auto' && /(?:youtube\.com|youtu\.be|youtube-nocookie\.com)/i.test(targetUrl));
            const endpoint = isFacebookTarget
                ? '/api/facebook/resolve'
                : (isXhamsterTarget ? '/api/xhamster/resolve' : (isXnxxTarget ? '/api/xnxx/resolve' : (isYouTubeTarget ? '/api/youtube/resolve' : '/api/media/resolve')));

            const res = await fetch(endpoint, {
                method: 'POST',
                headers,
                body: JSON.stringify(payload),
            });

            const json = await res.json();
            if (res.status === 401 && optionsGrid) {
                optionsGrid.classList.add('open');
            }
            if (res.status === 403 && json.error_code === 'human_verification_required') {
                sessionStorage.removeItem('terabox_human_pass');
                humanPass = null;
                if (json.challenge) {
                    humanToken = json.challenge.token;
                    if (humanQuestion) humanQuestion.textContent = json.challenge.question;
                    if (humanAnswerInput) {
                        humanAnswerInput.value = '';
                        humanAnswerInput.focus();
                    }
                }
            }
            if (!res.ok || !json.success) {
                const reqErr = new Error(json.error || `Request failed (${res.status})`);
                reqErr.status = res.status;
                reqErr.errorCode = json.error_code || '';
                throw reqErr;
            }

            if (requireHumanVerify && payload.human_answer && !humanPass) {
                // Consume inline check succeeded; refresh fresh challenge for any future pass
                await refreshHumanChallenge();
            }

            const data = json.data;
            currentData = data;
            currentDir = data.dir || '/';
            if (activePlatformBadge) {
                activePlatformBadge.textContent = 'Platform: ' + (data.platform_label || data.platform);
            }

            const elapsedSec = (performance.now() - resolveStartedAt) / 1000;
            if (typeof dispatchSmartNotification === 'function' && typeof classifyResolveOutcome === 'function') {
                dispatchSmartNotification(classifyResolveOutcome(data, elapsedSec));
            } else if (data.note) {
                showAlert(data.note, 'info');
            }

            renderMetadata(data);
            if (proPlayer) proPlayer.stop();
            playerWrap.classList.remove('active');
            if (playerIdleBanner) {
                playerIdleBanner.classList.remove('hidden');
                if (playerIdleImg) {
                    const rawThumb = String(data.metadata?.thumbnail || '').trim();
                    const isJunkThumb = !rawThumb || /\/rsrc\.php\/|\.gif(?:$|\?|#)|favicon\.ico/i.test(rawThumb);
                    if (!isJunkThumb) {
                        playerIdleImg.onerror = () => {
                            playerIdleImg.removeAttribute('src');
                            playerIdleImg.style.display = 'none';
                        };
                        playerIdleImg.onload = () => {
                            if (playerIdleImg.naturalWidth > 0 && playerIdleImg.naturalWidth < 120 && playerIdleImg.naturalHeight < 120) {
                                playerIdleImg.removeAttribute('src');
                                playerIdleImg.style.display = 'none';
                            }
                        };
                        playerIdleImg.src = rawThumb;
                        playerIdleImg.style.display = '';
                    } else {
                        playerIdleImg.removeAttribute('src');
                        playerIdleImg.style.display = 'none';
                    }
                }
            }
            if (embedShareBox) {
                if (data.player?.iframe_html && data.player?.embed_url) {
                    activeEmbedHtml = data.player.iframe_html;
                    if (embedIframePreview) embedIframePreview.textContent = data.player.iframe_html;
                    if (openEmbedLink) openEmbedLink.href = data.player.embed_url;
                    embedShareBox.classList.add('active');
                } else {
                    activeEmbedHtml = '';
                    embedShareBox.classList.remove('active');
                }
            }
            renderQualityList(data);
            renderContainerList(data);
            renderAudioList(data);
            renderBreadcrumbs(currentDir, data.files || []);
            renderFiles(data.files || [], data.platform === 'terabox');

            if (json.history) {
                historyState = json.history;
                renderHistorySections(historyState);
            }

            succeeded = true;
            studioSection.classList.add('active');
            studioSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            if (typeof tryRunPendingAutoConvert === 'function') {
                tryRunPendingAutoConvert();
            }
        } catch (err) {
            const elapsedSec = (performance.now() - resolveStartedAt) / 1000;
            if (typeof dispatchSmartNotification === 'function' && typeof classifyResolveError === 'function') {
                dispatchSmartNotification(classifyResolveError(err, elapsedSec));
            } else {
                showAlert(err.message || 'Unable to resolve URL.', 'error');
            }
        } finally {
            finishProgress(succeeded);
            resolveBtn.disabled = false;
            resolveBtn.classList.remove('is-loading');
            if (resolveBtnLabel) resolveBtnLabel.textContent = 'Resolve Link';
        }
    }

    function renderMetadata(data) {
        const m = data.metadata || {};
        metaThumbWrap.innerHTML = '';
        if (m.thumbnail) {
            const img = document.createElement('img');
            img.className = 'meta-thumb';
            img.loading = 'lazy';
            img.decoding = 'async';
            img.referrerPolicy = 'no-referrer';
            img.src = m.thumbnail;
            img.alt = m.title || 'Thumbnail';
            metaThumbWrap.appendChild(img);
        } else {
            const box = document.createElement('div');
            box.className = 'meta-thumb';
            box.textContent = '🎬';
            metaThumbWrap.appendChild(box);
        }

        metaTags.innerHTML = '';
        const tags = [
            data.platform_label || data.platform,
            data.strategy ? `Strategy: ${data.strategy}` : null,
            data.cached ? 'Cached' : 'Live',
        ].filter(Boolean);
        for (const t of tags) {
            const span = document.createElement('span');
            span.className = 'pill ok';
            span.textContent = t;
            metaTags.appendChild(span);
        }

        metaTitle.textContent = m.title || 'Untitled Media';
        metaDesc.textContent = m.description || '';

        const pairs = [
            ['Author', m.author],
            ['Duration', m.duration_formatted],
            ['Views', m.views],
            ['Published', m.published_at],
            ['Size', m.size_formatted],
            ['MIME', m.mime_type],
            ['ID', m.share_id],
            ['MD5', m.md5],
            ['Items', m.file_count],
        ].filter(([, val]) => val !== null && val !== undefined && val !== '');

        metaKv.innerHTML = '';
        for (const [k, v] of pairs) {
            const box = document.createElement('div');
            box.className = 'kv-box';
            box.innerHTML = `<div class="kv-label">${k}</div><div class="kv-val"></div>`;
            box.querySelector('.kv-val').textContent = String(v);
            metaKv.appendChild(box);
        }
    }

