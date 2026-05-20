(function () {
    const json = async (url, options) => {
        const response = await fetch(url, options);
        const text = await response.text();

        try {
            return { response, data: JSON.parse(text) };
        } catch (error) {
            return {
                response,
                data: { error: text ? text.slice(0, 160) : 'The API did not return JSON.' },
            };
        }
    };

    window.ApiClient = { json };
})();
