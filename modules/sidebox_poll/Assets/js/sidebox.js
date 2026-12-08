'use strict';

document.querySelectorAll('[data-sidebox-poll]').forEach((container, pollIndex) => {
    if (!(container instanceof HTMLElement)) {
        return;
    }

    const loading = container.querySelector('[data-poll-loading]');
    const empty = container.querySelector('[data-poll-empty]');
    const error = container.querySelector('[data-poll-error]');
    const content = container.querySelector('[data-poll-content]');
    const question = container.querySelector('[data-poll-question]');
    const questionId = container.querySelector('[data-poll-question-id]');
    const form = container.querySelector('[data-poll-form]');
    const options = container.querySelector('[data-poll-options]');
    const results = container.querySelector('[data-poll-results]');
    const login = container.querySelector('[data-poll-login]');
    const toggle = container.querySelector('[data-poll-toggle]');
    const feedback = container.querySelector('[data-poll-feedback]');
    const navigation = container.querySelector('[data-poll-navigation]');
    const previous = container.querySelector('[data-poll-previous]');
    const next = container.querySelector('[data-poll-next]');
    const position = container.querySelector('[data-poll-position]');
    let polls = [];
    let currentIndex = 0;
    let authenticated = false;
    let showingResults = false;

    if (
        !(loading instanceof HTMLElement)
        || !(empty instanceof HTMLElement)
        || !(error instanceof HTMLElement)
        || !(content instanceof HTMLElement)
        || !(question instanceof HTMLElement)
        || !(questionId instanceof HTMLInputElement)
        || !(form instanceof HTMLFormElement)
        || !(options instanceof HTMLFieldSetElement)
        || !(results instanceof HTMLElement)
        || !(login instanceof HTMLElement)
        || !(toggle instanceof HTMLButtonElement)
        || !(feedback instanceof HTMLElement)
        || !(navigation instanceof HTMLElement)
        || !(previous instanceof HTMLButtonElement)
        || !(next instanceof HTMLButtonElement)
        || !(position instanceof HTMLElement)
    ) {
        return;
    }

    const setVisible = (element, visible) => {
        element.hidden = !visible;
    };

    const updateCsrf = (payload) => {
        if (
            typeof payload?.csrfName !== 'string'
            || typeof payload?.csrfHash !== 'string'
            || payload.csrfName.length === 0
            || payload.csrfHash.length === 0
        ) {
            return;
        }
        document.querySelectorAll('input[type="hidden"]').forEach((input) => {
            if (input instanceof HTMLInputElement && input.name === payload.csrfName) {
                input.value = payload.csrfHash;
            }
        });
    };

    const validAnswer = (answer) => (
        typeof answer === 'object'
        && answer !== null
        && Number.isSafeInteger(answer.id)
        && answer.id > 0
        && typeof answer.answer === 'string'
        && answer.answer.length > 0
        && answer.answer.length <= 50
        && Number.isSafeInteger(answer.votes)
        && answer.votes >= 0
        && Number.isSafeInteger(answer.percent)
        && answer.percent >= 0
        && answer.percent <= 100
    );

    const validPoll = (poll) => (
        typeof poll === 'object'
        && poll !== null
        && Number.isSafeInteger(poll.questionId)
        && poll.questionId > 0
        && typeof poll.question === 'string'
        && poll.question.length > 0
        && poll.question.length <= 50
        && Array.isArray(poll.answers)
        && poll.answers.length >= 2
        && poll.answers.length <= 10
        && poll.answers.every(validAnswer)
        && typeof poll.canVote === 'boolean'
        && (
            poll.votedAnswer === null
            || (
                Number.isSafeInteger(poll.votedAnswer)
                && poll.votedAnswer > 0
                && poll.answers.some((answer) => answer.id === poll.votedAnswer)
            )
        )
    );

    const answerOption = (answer) => {
        const wrapper = document.createElement('div');
        const label = document.createElement('label');
        const input = document.createElement('input');
        const text = document.createTextNode(` ${answer.answer}`);
        const id = `poll-${pollIndex}-option-${answer.id}`;
        wrapper.className = 'poll_answer';
        input.type = 'radio';
        input.name = 'answer';
        input.id = id;
        input.value = String(answer.id);
        input.required = true;
        label.htmlFor = id;
        label.append(input, text);
        wrapper.append(label);

        return wrapper;
    };

    const answerResult = (answer, votedAnswer) => {
        const wrapper = document.createElement('div');
        const votes = document.createElement('div');
        const label = document.createElement(
            answer.id === votedAnswer ? 'strong' : 'span',
        );
        const bar = document.createElement('div');
        const fill = document.createElement('div');
        wrapper.className = 'poll_answer';
        votes.className = 'poll_votes_count';
        votes.textContent = `${answer.votes} ${container.dataset.votesLabel ?? ''}`.trim();
        label.textContent = `${answer.answer} (${answer.percent}%)`;
        bar.className = 'poll_bar';
        bar.setAttribute('role', 'progressbar');
        bar.setAttribute('aria-valuemin', '0');
        bar.setAttribute('aria-valuemax', '100');
        bar.setAttribute('aria-valuenow', String(answer.percent));
        fill.className = 'poll_bar_fill';
        fill.style.width = `${answer.percent}%`;
        bar.append(fill);
        wrapper.append(votes, label, bar);

        return wrapper;
    };

    const setPanel = (showResults) => {
        const poll = polls[currentIndex];
        if (!validPoll(poll)) {
            return;
        }
        showingResults = showResults;
        setVisible(form, !showResults && poll.canVote);
        setVisible(results, showResults);
        toggle.textContent = showResults
            ? (container.dataset.optionsLabel ?? '')
            : (container.dataset.resultsLabel ?? '');
    };

    const renderCurrent = () => {
        const poll = polls[currentIndex];
        if (!validPoll(poll)) {
            throw new Error('Invalid poll state.');
        }

        question.textContent = poll.question;
        questionId.value = String(poll.questionId);
        options.replaceChildren(...poll.answers.map(answerOption));
        results.replaceChildren(
            ...poll.answers.map((answer) => answerResult(answer, poll.votedAnswer)),
        );
        setVisible(login, !authenticated);
        setVisible(toggle, poll.canVote);
        setVisible(navigation, polls.length > 1);
        previous.disabled = currentIndex === 0;
        next.disabled = currentIndex === polls.length - 1;
        previous.setAttribute('aria-label', container.dataset.previousLabel ?? '');
        next.setAttribute('aria-label', container.dataset.nextLabel ?? '');
        position.textContent = `${currentIndex + 1} / ${polls.length}`;
        setVisible(feedback, false);
        setPanel(!poll.canVote || poll.votedAnswer !== null);
    };

    const render = (payload, preferredQuestionId = null) => {
        updateCsrf(payload);
        if (!Array.isArray(payload?.polls) || payload.polls.length > 20) {
            throw new Error('Invalid poll response.');
        }
        if (!payload.polls.every(validPoll) || typeof payload.authenticated !== 'boolean') {
            throw new Error('Invalid poll response.');
        }

        polls = payload.polls;
        authenticated = payload.authenticated;
        if (polls.length === 0) {
            currentIndex = 0;
            setVisible(loading, false);
            setVisible(error, false);
            setVisible(content, false);
            setVisible(empty, true);
            return;
        }
        const preferredIndex = Number.isSafeInteger(preferredQuestionId)
            ? polls.findIndex((poll) => poll.questionId === preferredQuestionId)
            : -1;
        currentIndex = preferredIndex >= 0
            ? preferredIndex
            : Math.min(currentIndex, polls.length - 1);
        setVisible(loading, false);
        setVisible(empty, false);
        setVisible(error, false);
        setVisible(content, true);
        renderCurrent();
    };

    const request = async (url, options = {}) => {
        if (typeof url !== 'string' || url.length === 0) {
            throw new Error('Poll request URL is missing.');
        }
        const target = new URL(url, window.location.origin);
        if (target.origin !== window.location.origin) {
            throw new Error('Cross-origin poll request blocked.');
        }
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 5000);
        try {
            const response = await fetch(target.href, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
                ...options,
            });
            const payload = await response.json();
            updateCsrf(payload);

            return { payload, response };
        } finally {
            window.clearTimeout(timeout);
        }
    };

    const load = async () => {
        try {
            const { payload, response } = await request(container.dataset.stateUrl);
            if (!response.ok || payload?.status !== 'success') {
                throw new Error('Poll request failed.');
            }
            render(payload);
        } catch {
            setVisible(loading, false);
            setVisible(empty, false);
            setVisible(content, false);
            setVisible(error, true);
        }
    };

    previous.addEventListener('click', () => {
        if (currentIndex > 0) {
            currentIndex -= 1;
            renderCurrent();
        }
    });
    next.addEventListener('click', () => {
        if (currentIndex < polls.length - 1) {
            currentIndex += 1;
            renderCurrent();
        }
    });
    toggle.addEventListener('click', () => setPanel(!showingResults));
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submitter = event.submitter;
        const currentQuestionId = polls[currentIndex]?.questionId ?? null;
        if (submitter instanceof HTMLButtonElement) {
            submitter.disabled = true;
        }
        setVisible(feedback, false);
        try {
            const { payload, response } = await request(
                container.dataset.voteUrl,
                {
                    body: new FormData(form, submitter),
                    method: 'POST',
                },
            );
            if (
                (response.ok || response.status === 409)
                && ['success', 'already_voted'].includes(payload?.status)
            ) {
                render(payload, currentQuestionId);
                feedback.textContent = typeof payload.message === 'string'
                    ? payload.message
                    : '';
                setVisible(feedback, feedback.textContent !== '');
                return;
            }
            feedback.textContent = typeof payload?.message === 'string'
                ? payload.message
                : (container.dataset.failedLabel ?? '');
            setVisible(feedback, true);
        } catch {
            feedback.textContent = container.dataset.failedLabel ?? '';
            setVisible(feedback, true);
        } finally {
            if (submitter instanceof HTMLButtonElement && form.hidden === false) {
                submitter.disabled = false;
            }
        }
    });

    load();
});
