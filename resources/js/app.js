const eventLabels = {
    goal: 'Gol',
    own_goal: 'Gol bunuh diri',
    yellow_card: 'Kartu kuning',
    red_card: 'Kartu merah',
    substitution: 'Pergantian pemain',
    match_status: 'Status pertandingan',
};

function renderEvents(events, list, deleteTemplate = null) {
    list.replaceChildren();

    for (const event of events) {
        const item = document.createElement('li');
        item.className = 'flex items-start gap-3 border-b border-slate-100 pb-3 last:border-0';
        item.dataset.eventId = event.id;
        const minute = document.createElement('span');
        minute.className = 'min-w-10 rounded-lg bg-blue-50 px-2 py-1 text-center text-xs font-black text-arena-800';
        minute.textContent = `${event.minute}'`;

        const description = document.createElement('span');
        description.className = 'flex-1 text-sm';
        const label = eventLabels[event.event_type] ?? event.event_type;
        const details = [label];
        if (event.event_type === 'substitution') {
            details.push(`keluar: ${event.player}`, `masuk: ${event.related_player}`);
        } else {
            details.push(event.player);
            if (event.related_player) {
                details.push(`assist: ${event.related_player}`);
            }
        }
        if (event.event_type === 'match_status' && event.metadata?.period) {
            details.push(event.metadata.period.replaceAll('_', ' '));
        }
        const icon = document.createElement('span');
        icon.className = 'grid size-7 shrink-0 place-items-center rounded-full bg-slate-50 text-base';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = ({
            goal: '⚽',
            own_goal: '🥅',
            yellow_card: '🟨',
            red_card: '🟥',
            substitution: '🔄',
            match_status: '⏱',
        })[event.event_type] ?? '•';
        description.textContent = details.filter(Boolean).join(' · ');
        item.append(minute, icon, description);
        if (deleteTemplate && event.event_type !== 'match_status') {
            const deleteForm = deleteTemplate.cloneNode(true);
            deleteForm.hidden = false;
            deleteForm.removeAttribute('data-event-delete-template');
            deleteForm.action = deleteForm.action.replace('EVENT_ID', String(event.id));
            item.append(deleteForm);
        }
        list.append(item);
    }

    if (events.length === 0) {
        const empty = document.createElement('li');
        empty.className = 'text-sm text-slate-500';
        empty.textContent = 'Belum ada kejadian pertandingan.';
        list.append(empty);
    }
}

function renderTournamentStandings(standings, body) {
    const existingRows = new Map(
        [...body.querySelectorAll('tr[data-team-id]')].map((row) => [Number(row.dataset.teamId), row]),
    );

    for (const [index, standing] of standings.entries()) {
        let row = existingRows.get(Number(standing.team_id));
        if (!row) {
            row = document.createElement('tr');
            row.dataset.teamId = standing.team_id;
            row.className = 'border-t border-blue-50';
            for (const field of ['position', 'team', 'played', 'won', 'drawn', 'lost', 'goals-for', 'goals-against', 'goal-difference', 'points', 'form']) {
                const cell = document.createElement('td');
                cell.dataset.field = field;
                cell.className = 'p-3';
                row.append(cell);
            }
        }

        row.querySelector('[data-field="position"]').textContent = String(index + 1);
        row.querySelector('[data-field="team"]').textContent = standing.team;
        for (const [field, value] of Object.entries({
            played: standing.played,
            won: standing.won,
            drawn: standing.drawn,
            lost: standing.lost,
            'goals-for': standing.goals_for,
            'goals-against': standing.goals_against,
            'goal-difference': standing.goal_difference,
            points: standing.points,
        })) {
            row.querySelector(`[data-field="${field}"]`).textContent = String(value);
        }

        const liveBadge = row.querySelector('[data-field="live"]');
        if (liveBadge) {
            liveBadge.classList.toggle('hidden', !standing.is_live);
        } else if (standing.is_live) {
            const badge = document.createElement('span');
            badge.dataset.field = 'live';
            badge.className = 'ml-2 rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-black uppercase tracking-wide text-red-700';
            badge.textContent = 'Live';
            row.querySelector('[data-field="team"]').after(badge);
        }

        const form = row.querySelector('[data-field="form"]');
        form.replaceChildren();
        for (const result of standing.form) {
            const badge = document.createElement('span');
            badge.className = `grid size-6 place-items-center rounded text-[10px] font-black text-white ${
                result === 'W' ? 'bg-emerald-600' : result === 'D' ? 'bg-amber-500' : 'bg-red-600'
            }`;
            badge.textContent = result;
            form.append(badge);
        }
        if (!standing.form) {
            form.textContent = '—';
        }

        body.append(row);
    }

    for (const [teamId, row] of existingRows) {
        if (!standings.some((standing) => Number(standing.team_id) === teamId)) {
            row.remove();
        }
    }
}

function renderTournamentMatches(matches, root) {
    const matchElements = new Map();
    for (const element of root.querySelectorAll('[data-live-match]')) {
        const matchId = Number(element.dataset.matchId);
        matchElements.set(matchId, [...(matchElements.get(matchId) ?? []), element]);
    }

    for (const match of matches) {
        const elements = matchElements.get(Number(match.id));
        if (!elements) {
            continue;
        }

        for (const element of elements) {
            const homeScore = element.querySelector('[data-field="home-score"]');
            const awayScore = element.querySelector('[data-field="away-score"]');
            const status = element.querySelector('[data-field="status"]');
            const minute = element.querySelector('[data-field="minute"]');
            if (homeScore) {
                homeScore.textContent = String(match.home_score);
            }
            if (awayScore) {
                awayScore.textContent = String(match.away_score);
            }
            if (status) {
                status.textContent = `${match.status}${match.period ? ` · ${match.period.replaceAll('_', ' ')}` : ''}`;
            }
            if (minute) {
                minute.textContent = `${match.minute ?? 0}′`;
            }

            const events = element.querySelector('[data-field="events"]');
            if (events) {
                renderEvents(match.events, events);
            }
        }
    }
}

function initializePolling(root, update) {
    let requestInProgress = false;
    const refresh = async () => {
        if (requestInProgress || document.visibilityState === 'hidden') {
            return;
        }

        requestInProgress = true;
        try {
            const response = await fetch(root.dataset.liveUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) {
                throw new Error(`Live update failed with status ${response.status}`);
            }
            update(await response.json());
        } catch (error) {
            console.error('Unable to refresh live match data.', error);
        } finally {
            requestInProgress = false;
        }
    };

    refresh();
    window.setInterval(refresh, 10000);
}

document.querySelectorAll('[data-event-dialog]').forEach((dialog) => {
    const form = dialog.querySelector('form');
    const typeSelect = form.querySelector('[data-event-type]');
    const teamSelect = form.querySelector('[data-event-team]');
    const playerSelect = form.querySelector('[data-event-player]');
    const relatedSelect = form.querySelector('[data-event-related]');
    const relatedLabel = form.querySelector('[data-event-field="related"]');

    const updateEventFields = () => {
        const eventType = typeSelect.value;
        const teamId = teamSelect.value;

        form.querySelectorAll('[data-event-field]').forEach((field) => {
            const fieldName = field.dataset.eventField;
            const visible = fieldName === 'goal'
                ? eventType === 'goal'
                : fieldName === 'card'
                    ? eventType === 'red_card'
                    : eventType === 'goal' || eventType === 'substitution';
            field.classList.toggle('hidden', !visible);
            const control = field.querySelector('[data-event-required]');
            if (control) {
                control.required = visible;
            }
        });

        for (const option of playerSelect.options) {
            option.hidden = option.dataset.team !== teamId || option.dataset.onPitch !== '1';
            option.disabled = option.hidden;
        }
        if (playerSelect.selectedOptions[0]?.disabled) {
            playerSelect.value = [...playerSelect.options].find((option) => !option.disabled)?.value ?? '';
        }

        const requireIncomingPlayer = eventType === 'substitution';
        relatedLabel.querySelector('select').required = requireIncomingPlayer;
        for (const option of relatedSelect.options) {
            const isSameTeam = option.dataset.team === teamId;
            const isBenchPlayer = option.dataset.onPitch === '0';
            const isActiveAssist = option.dataset.onPitch === '1';
            const isEligible = eventType === 'substitution' ? isBenchPlayer : isActiveAssist;
            option.hidden = !option.value || !isSameTeam || !isEligible || option.value === playerSelect.value;
            option.disabled = option.hidden;
        }
        if (relatedSelect.selectedOptions[0]?.disabled) {
            relatedSelect.value = '';
        }
    };

    document.querySelectorAll('[data-open-event-dialog]').forEach((button) => {
        button.addEventListener('click', () => {
            updateEventFields();
            dialog.showModal();
        });
    });
    dialog.querySelectorAll('[data-close-event-dialog]').forEach((button) => {
        button.addEventListener('click', () => dialog.close());
    });
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
    typeSelect.addEventListener('change', updateEventFields);
    teamSelect.addEventListener('change', updateEventFields);
    playerSelect.addEventListener('change', updateEventFields);
    updateEventFields();
});

document.querySelectorAll('[data-live-root]').forEach((root) => {
    initializePolling(root, (data) => {
        const standings = root.querySelector('[data-live-standings]');
        if (standings) {
            renderTournamentStandings(data.standings, standings);
        }
        renderTournamentMatches(data.matches, root);
    });
});

document.querySelectorAll('[data-live-match-page]').forEach((root) => {
    initializePolling(root, (data) => {
        root.querySelector('[data-field="home-score"]').textContent = String(data.home_score);
        root.querySelector('[data-field="away-score"]').textContent = String(data.away_score);
        root.querySelector('[data-field="status"]').textContent =
            `${data.status}${data.period ? ` · ${data.period.replaceAll('_', ' ')}` : ''}`;
        renderEvents(
            data.events,
            root.querySelector('[data-live-events]'),
            root.querySelector('[data-event-delete-template]'),
        );
    });
});

const liveScoreSections = document.querySelectorAll('[data-live-scores-url]');

for (const section of liveScoreSections) {
    const statusMessage = section.querySelector('[data-live-status]');
    let requestInProgress = false;

    const refreshLiveScores = async () => {
        if (requestInProgress || document.visibilityState !== 'visible') {
            return;
        }

        requestInProgress = true;

        try {
            const response = await fetch(section.dataset.liveScoresUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (!response.ok) {
                throw new Error(`Livescore request failed with status ${response.status}`);
            }

            const payload = await response.json();

            if (!Array.isArray(payload.matches)) {
                throw new Error('Livescore response has an invalid shape');
            }

            const renderedIds = new Set(
                [...section.querySelectorAll('[data-live-match-id]')].map((match) => match.dataset.liveMatchId),
            );
            const responseIds = new Set(payload.matches.map((match) => String(match.id)));

            if (renderedIds.size !== responseIds.size || [...renderedIds].some((id) => !responseIds.has(id))) {
                window.location.reload();
                return;
            }

            const scoresById = new Map(payload.matches.map((match) => [String(match.id), match]));

            for (const matchElement of section.querySelectorAll('[data-live-match-id]')) {
                const match = scoresById.get(matchElement.dataset.liveMatchId);

                if (
                    matchElement.hasAttribute('data-live-event-count')
                    && Number(matchElement.dataset.liveEventCount) !== match.event_count
                ) {
                    window.location.reload();
                    return;
                }

                for (const scoreElement of matchElement.querySelectorAll('[data-live-home-score]')) {
                    scoreElement.textContent = match.home_score;
                }

                for (const scoreElement of matchElement.querySelectorAll('[data-live-away-score]')) {
                    scoreElement.textContent = match.away_score;
                }

                for (const minuteElement of matchElement.querySelectorAll('[data-live-minute]')) {
                    minuteElement.textContent = `${match.minute ?? 0}′`;
                }
            }

            if (statusMessage) {
                const refreshedAt = new Date().toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                });
                statusMessage.textContent = `Livescore diperbarui ${refreshedAt}.`;
            }
        } catch (error) {
            if (statusMessage) {
                statusMessage.textContent = 'Koneksi livescore terputus. Mencoba kembali…';
            }

            console.error('Gagal memperbarui livescore.', error);
        } finally {
            requestInProgress = false;
        }
    };

    refreshLiveScores();
    window.setInterval(refreshLiveScores, 5000);
}

for (const form of document.querySelectorAll('[data-match-event-form]')) {
    const eventType = form.querySelector('[data-event-type]');
    const relatedPlayerField = form.querySelector('[data-related-player-field]');
    const relatedPlayerSelect = relatedPlayerField.querySelector('select');
    const playerLabel = form.querySelector('[data-player-label]');
    const relatedPlayerLabel = form.querySelector('[data-related-player-label]');
    const teamSelect = form.querySelector('[data-team-select]');
    const playerSelect = form.querySelector('[name="player_id"]');

    const updateEventFields = () => {
        const isGoal = eventType.value === 'goal';
        const isRedCard = eventType.value === 'red_card';
        const isSubstitution = eventType.value === 'substitution';

        for (const field of form.querySelectorAll('[data-event-field]')) {
            const fieldName = field.dataset.eventField;
            const visible = fieldName === 'goal' ? isGoal : fieldName === 'card' ? isRedCard : false;
            field.classList.toggle('hidden', !visible);
            const control = field.querySelector('[data-event-required]');
            if (control) {
                control.required = visible;
            }
        }

        relatedPlayerField.classList.toggle('hidden', !(isGoal || isSubstitution));
        relatedPlayerSelect.required = isSubstitution;
        playerLabel.textContent = isSubstitution ? 'Pemain keluar' : 'Pemain';
        relatedPlayerLabel.textContent = isSubstitution ? 'Pemain masuk' : 'Assist (opsional)';
        if (!isGoal && !isSubstitution) {
            relatedPlayerSelect.value = '';
        }

        for (const option of playerSelect.options) {
            const isEligible = option.dataset.teamId === teamSelect.value && option.dataset.onPitch === '1';
            option.hidden = !option.value || !isEligible;
            option.disabled = option.hidden;
        }
        if (playerSelect.selectedOptions[0]?.disabled) {
            playerSelect.value = '';
        }

        for (const option of relatedPlayerSelect.options) {
            if (!option.value) {
                continue;
            }
            const isSameTeam = option.dataset.teamId === teamSelect.value;
            const isEligible = isSubstitution
                ? option.dataset.onPitch === '0'
                : option.dataset.onPitch === '1';
            option.hidden = !isSameTeam || !isEligible || option.value === playerSelect.value;
            option.disabled = option.hidden;
        }
        if (relatedPlayerSelect.selectedOptions[0]?.disabled) {
            relatedPlayerSelect.value = '';
        }
    };

    eventType.addEventListener('change', updateEventFields);
    teamSelect.addEventListener('change', updateEventFields);
    playerSelect.addEventListener('change', updateEventFields);
    updateEventFields();
}

for (const form of document.querySelectorAll('[data-lineup-form]')) {
    const requiredPlayers = Number(form.dataset.lineupSize);
    const playerInputs = [...form.querySelectorAll('input[name="player_ids[]"]')];
    const countOutput = form.querySelector('[data-lineup-count]');
    const submitButton = form.querySelector('button[type="submit"]');

    const updateLineupCount = () => {
        const selectedPlayers = playerInputs.filter((input) => input.checked).length;
        countOutput.textContent = `${selectedPlayers} / ${requiredPlayers} pemain dipilih`;
        submitButton.disabled = selectedPlayers !== requiredPlayers;
    };

    for (const playerInput of playerInputs) {
        playerInput.addEventListener('change', updateLineupCount);
    }

    updateLineupCount();
}
