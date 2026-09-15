CREATE OR REPLACE FUNCTION send_post_new(p_text IN VARCHAR2, p_url IN VARCHAR) RETURN CLOB IS
  req        utl_http.req;
  res        utl_http.resp;
  l_chunk    VARCHAR2(32767);
  l_clob     CLOB;
  l_host     VARCHAR2(256);
  http_failure EXCEPTION;
  PRAGMA EXCEPTION_INIT(http_failure, -29273);

  FUNCTION extract_host(p_url IN VARCHAR2) RETURN VARCHAR2 IS
    l_start PLS_INTEGER;
    l_end   PLS_INTEGER;
  BEGIN
    l_start := INSTR(p_url, '//') + 2;
    l_end   := INSTR(p_url, '/', l_start);
    IF l_end = 0 THEN
      l_end := LENGTH(p_url) + 1;
    END IF;
    RETURN SUBSTR(p_url, l_start, l_end - l_start);
  END;

BEGIN
  DBMS_LOB.createtemporary(l_clob, FALSE);
  l_host := extract_host(p_url);

  BEGIN
    req := utl_http.begin_request(p_url, 'POST', 'HTTP/1.1');
  EXCEPTION
    WHEN OTHERS THEN
      DBMS_LOB.freetemporary(l_clob);
      RETURN 'ERROR - Interni server nije dostupan: ' || SQLERRM;
  END;

  -- Baza EE8MSWIN1250: write_text salje CP1250 bajtove.
  -- PHP connector (decodeOracleBody) radi CP1250 -> UTF-8.
  -- NE koristiti string_to_raw + write_raw na ovoj bazi (pravi Å¡ mojibake).
  utl_http.set_header(req, 'Host',           l_host);
  utl_http.set_header(req, 'User-Agent',     'Mozilla/5.0');
  utl_http.set_header(req, 'Content-Type',   'application/json; charset=windows-1250');
  utl_http.set_header(req, 'Content-Length', LENGTHB(p_text));
  utl_http.set_header(req, 'Connection',     'close');
  utl_http.set_transfer_timeout(60);

  utl_http.write_text(req, p_text);

  BEGIN
    res := utl_http.get_response(req);
    DBMS_OUTPUT.put_line('HTTP Status: ' || res.status_code || ' ' || res.reason_phrase);
  EXCEPTION
    WHEN utl_http.transfer_timeout THEN
      BEGIN utl_http.end_response(res); EXCEPTION WHEN OTHERS THEN NULL; END;
      DBMS_LOB.freetemporary(l_clob);
      RETURN 'ERROR - Transfer timeout';
    WHEN http_failure THEN
      BEGIN utl_http.end_response(res); EXCEPTION WHEN OTHERS THEN NULL; END;
      DBMS_LOB.freetemporary(l_clob);
      RETURN 'ERROR - HTTP failure: ' || UTL_HTTP.get_detailed_sqlerrm;
    WHEN OTHERS THEN
      BEGIN utl_http.end_response(res); EXCEPTION WHEN OTHERS THEN NULL; END;
      DBMS_LOB.freetemporary(l_clob);
      RETURN 'ERROR - get_response: ' || SQLERRM;
  END;

  BEGIN
    LOOP
      utl_http.read_text(res, l_chunk, 32767);
      DBMS_LOB.append(l_clob, l_chunk);
    END LOOP;
  EXCEPTION
    WHEN utl_http.end_of_body THEN
      utl_http.end_response(res);
    WHEN OTHERS THEN
      obradi_gresku(pn_err_code => SQLCODE,
                    pv_err_msg  => SQLERRM,
                    pc_program  => 'send_post_new');
      BEGIN utl_http.end_response(res); EXCEPTION WHEN OTHERS THEN NULL; END;
  END;

  RETURN l_clob;

EXCEPTION
  WHEN OTHERS THEN
    BEGIN utl_http.end_response(res); EXCEPTION WHEN OTHERS THEN NULL; END;
    IF DBMS_LOB.istemporary(l_clob) = 1 THEN
      DBMS_LOB.freetemporary(l_clob);
    END IF;
    RETURN 'ERROR - Unexpected: ' || SQLERRM;
END send_post_new;
/
