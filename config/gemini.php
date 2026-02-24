<?php

return [
    /**
     * The API key for the Google Gemini service.
     *
     * This key is used to authenticate your requests to the Gemini API. You can
     * obtain this key from the Google AI Studio dashboard. It is recommended
     * to store this key in your .env file for security.
     */
    'api_key' => env('GEMINI_API_KEY'),

    /**
     * The base URI for the Gemini API.
     *
     * This is the endpoint that the application will send requests to. It's
     * generally not necessary to change this unless you are using a proxy
     * or a different version of the API.
     */
    'base_uri' => 'https://generativelanguage.googleapis.com/v1beta/',

    /**
     * The model to use for the Gemini API.
     */
    'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
];
